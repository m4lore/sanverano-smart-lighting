<?php

namespace App\Actions\Ingestion;

use App\Enums\Lot;
use App\Enums\Vendor;
use App\Models\Reading;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class IngestHistory
{
    public function __construct(private IngestTelemetry $ingest) {}

    /**
     * @return object{new: int, duplicates: int, skipped: int, errors: int}
     */
    public function handle(string $path): object
    {
        if (Reading::exists()) throw new \Exception('Lo storico va importato su un db senza letture: stoppa il worker, lancia "php artisan migrate:fresh --seed", importa lo storico e riavvia il worker.');

        $as = collect(config('sanverano.adapters'))->map(fn ($c) => app($c))->keyBy(fn ($a) => $a->vendor()->value)->all();
        $n = (object) ['new' => 0, 'duplicates' => 0, 'skipped' => 0, 'errors' => 0];

        foreach (File::lines($path) as $l) {

            try {
                $r = json_decode($l, flags: JSON_THROW_ON_ERROR);
                $a = $as[Vendor::fromLot(Lot::from($r->lot))->value] ?? null;

                if ($a === null) {
                    $n->skipped++;

                    continue;
                }

                $p = is_string($r->payload) ? $r->payload : json_encode($r->payload);
                $new = $this->ingest->handle($a->parse($r->topic, $p, CarbonImmutable::parse($r->received_at)));
                $n->{$new ? 'new' : 'duplicates'}++;
            } catch (\Throwable $e) {
                $n->errors++;
                Log::warning("Riga dello storico scartata: {$e->getMessage()}");
            }
        }

        return $n;
    }
}
