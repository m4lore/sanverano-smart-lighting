<?php

namespace App\Services\Lighting;

use Carbon\CarbonImmutable;

class AstronomicalClock
{
    public function isLit(CarbonImmutable $at): bool
    {
        return $at < $this->night($at)->off;
    }

    /** @return object{on: CarbonImmutable, dim: CarbonImmutable, full: CarbonImmutable, off: CarbonImmutable} */
    public function night(CarbonImmutable $at): object
    {
        $p = config('sanverano.profile');
        $day = $at->setTimezone(config('sanverano.site.timezone'))->startOfDay();
        if ($at < $this->switchOn($day)) $day = $day->subDay();
        $next = $day->addDay();

        return (object) [
            'on' => $this->switchOn($day),
            'dim' => $day->setTimeFromTimeString($p['dim_at'])->utc(),
            'full' => $next->setTimeFromTimeString($p['full_at'])->utc(),
            'off' => $this->switchOff($next),
        ];
    }

    private function switchOn(CarbonImmutable $day): CarbonImmutable
    {
        $s = $this->sun($day->midDay()->getTimestamp());

        return CarbonImmutable::createFromTimestampUTC($s->sunset + config('sanverano.site.sunset_offset_min') * 60);
    }

    private function switchOff(CarbonImmutable $day): CarbonImmutable
    {
        $s = $this->sun($day->midDay()->getTimestamp());

        return CarbonImmutable::createFromTimestampUTC($s->sunrise + config('sanverano.site.sunrise_offset_min') * 60);
    }

    /** @return object{sunrise: int, sunset: int} */
    private function sun(int $at): object
    {
        $c = config('sanverano.site');

        return (object) date_sun_info($at, $c['lat'], $c['lng']);
    }
}
