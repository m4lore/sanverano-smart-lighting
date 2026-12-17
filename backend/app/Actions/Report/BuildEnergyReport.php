<?php

namespace App\Actions\Report;

use App\Enums\DeviationShape;
use App\Enums\Lot;
use App\Models\Cabinet;
use App\Models\CounterReset;
use App\Models\EnergyHour;
use App\Services\Lighting\AstronomicalClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** @phpstan-type CabinetEnergy object{cabinet: Cabinet, measured_wh: int, expected_wh: float, deviation: float, out: bool, first_week: float, last_week: float, jump: object{date: string, points: float}|null, shape: DeviationShape, resets: Collection<int, CarbonImmutable>, nights: Collection<int, object{date: string, measured_wh: int, expected_wh: float, deviation: float}>} */
class BuildEnergyReport
{
    private const WEEK = 7;

    public function __construct(private AstronomicalClock $clock) {}

    /** @return Collection<int, CabinetEnergy> */
    public function handle(): Collection
    {
        $from = CarbonImmutable::parse(config('sanverano.report.from'), 'UTC');
        $to = CarbonImmutable::parse(config('sanverano.report.to'), 'UTC');
        $tol = config()->integer('sanverano.report.tolerance_percent');
        $nights = $this->nights($from, $to);
        $cs = Cabinet::where('lot', Lot::C)->with('device')->withSum('points', 'rated_power_w')->get();
        $ids = $cs->pluck('device.id');
        $hours = EnergyHour::whereIn('device_id', $ids)->whereBetween('hour', [$from, $to])->get()->groupBy('device_id');
        $resets = CounterReset::whereIn('device_id', $ids)->whereBetween('reset_at', [$from, $to])->get()->groupBy('device_id');

        /** @var Collection<int, CabinetEnergy> $rows */
        $rows = $cs->map(function (Cabinet $c) use ($nights, $hours, $resets, $tol) {
            $rated = (int) $c->getAttribute('points_sum_rated_power_w');
            $wh = $hours->get($c->device?->id, collect())
                ->groupBy(fn (EnergyHour $h) => $this->nightOf(CarbonImmutable::instance($h->hour)))
                ->map->sum('wh');
            $ns = $nights->map(fn ($n) => $this->compare((int) $wh->get($this->nightOf($n->on), 0), $rated * $this->litHours($n), $this->nightOf($n->on)));
            $d = $ns->pluck('deviation');
            $first = round($d->take(self::WEEK)->avg(), 1);
            $last = round($d->take(-self::WEEK)->avg(), 1);
            $jump = $ns->sliding(2)
                ->map(fn ($p) => (object) ['date' => $p->last()->date, 'points' => round(abs($p->last()->deviation - $p->first()->deviation), 1)])
                ->sortByDesc('points')
                ->first();
            $m = $ns->sum('measured_wh');
            $e = $ns->sum('expected_wh');
            $dev = $this->deviation($m, $e);

            return (object) [
                'cabinet' => $c,
                'measured_wh' => $m,
                'expected_wh' => $e,
                'deviation' => $dev,
                'out' => abs($dev) > $tol,
                'first_week' => $first,
                'last_week' => $last,
                'jump' => $jump,
                'shape' => $this->shape($last - $first, $jump->points ?? 0.0, $tol),
                'resets' => $resets->get($c->device?->id, collect())->map(fn (CounterReset $r) => CarbonImmutable::instance($r->reset_at)),
                'nights' => $ns,
            ];
        })->sort(fn ($a, $b) => [$b->out, abs($b->deviation)] <=> [$a->out, abs($a->deviation)])->values();

        return $rows;
    }

    /** @return Collection<int, object{on: CarbonImmutable, dim: CarbonImmutable, full: CarbonImmutable, off: CarbonImmutable}> */
    private function nights(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $day = $from->setTimezone(config('sanverano.site.timezone'))->startOfDay();

        return collect(range(0, (int) $from->diffInDays($to)))
            ->map(fn ($i) => $this->clock->night($day->addDays($i)->setTime(23, 59)))
            ->filter(fn ($n) => $n->on >= $from && $n->off <= $to)
            ->values();
    }

    private function nightOf(CarbonImmutable $at): string
    {
        return $at->setTimezone(config('sanverano.site.timezone'))->subHours(12)->toDateString();
    }

    /** @param object{on: CarbonImmutable, dim: CarbonImmutable, full: CarbonImmutable, off: CarbonImmutable} $n */
    private function litHours(object $n): float
    {
        $h = fn ($a, $b) => $a->diffInSeconds($b) / 3600;

        return $h($n->on, $n->dim) + $h($n->dim, $n->full) * config('sanverano.profile.dim_percent') / 100 + $h($n->full, $n->off);
    }

    /** @return object{date: string, measured_wh: int, expected_wh: float, deviation: float} */
    private function compare(int $measured, float $expected, string $date): object
    {
        return (object) ['date' => $date, 'measured_wh' => $measured, 'expected_wh' => $expected, 'deviation' => $this->deviation($measured, $expected)];
    }

    private function deviation(float $measured, float $expected): float
    {
        return round(($measured - $expected) / $expected * 100, 1);
    }

    private function shape(float $change, float $jump, int $tol): DeviationShape
    {
        if (abs($change) <= $tol) return DeviationShape::Constant;

        return $jump > $tol ? DeviationShape::Step : DeviationShape::Drift;
    }
}
