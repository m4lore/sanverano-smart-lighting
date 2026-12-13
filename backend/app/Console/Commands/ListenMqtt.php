<?php

namespace App\Console\Commands;

use App\Actions\Ingestion\IngestTelemetry;
use App\Services\Ingestion\VendorAdapter;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Facades\MQTT;

class ListenMqtt extends Command
{
    protected $signature = 'mqtt:listen';

    protected $description = 'Ascolta la telemetria MQTT dei fornitori e la salva';

    public function handle(IngestTelemetry $ingest): void
    {
        $mqtt = MQTT::connection();

        foreach (config('sanverano.adapters') as $class) {
            /** @var VendorAdapter $a */
            $a = app($class);

            $mqtt->subscribe($a->topic(), function (string $topic, string $payload) use ($a, $ingest) {
                try {
                    $ingest->handle($a->parse($topic, $payload, CarbonImmutable::now()));
                } catch (\Throwable $e) {
                    Log::warning("Messaggio scartato su $topic: {$e->getMessage()}");
                }
            }, 1);

            $this->info("In ascolto su {$a->topic()}");
        }

        $mqtt->loop();
    }
}
