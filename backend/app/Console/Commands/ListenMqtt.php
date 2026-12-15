<?php

namespace App\Console\Commands;

use App\Actions\Commands\ApplyAck;
use App\Actions\Commands\ReconcileCommands;
use App\Actions\Ingestion\IngestTelemetry;
use App\Services\Ingestion\AcknowledgesCommands;
use App\Services\Ingestion\VendorAdapter;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Contracts\MqttClient;
use PhpMqtt\Client\Facades\MQTT;

class ListenMqtt extends Command
{
    protected $signature = 'mqtt:listen';

    protected $description = 'Ascolta la telemetria e gli ack MQTT dei fornitori e li salva';

    public function handle(IngestTelemetry $ingest, ApplyAck $applyAck, ReconcileCommands $reconcile): void
    {
        $mqtt = MQTT::connection();

        foreach (config('sanverano.adapters') as $class) {
            /** @var VendorAdapter $a */
            $a = app($class);

            $this->subscribe($mqtt, $a->topic(), function (string $topic, string $payload) use ($a, $ingest, $reconcile) {
                $t = $a->parse($topic, $payload, CarbonImmutable::now());
                if ($ingest->handle($t) && ! ($a instanceof AcknowledgesCommands)) $reconcile->handle($t);
            });

            if (! ($a instanceof AcknowledgesCommands)) continue;

            $this->subscribe($mqtt, $a->ackTopic(), function (string $topic, string $payload) use ($a, $applyAck) {
                $applyAck->handle($a->parseAck($payload, CarbonImmutable::now()));
            });
        }

        $mqtt->loop();
    }

    private function subscribe(MqttClient $mqtt, string $filter, \Closure $handle): void
    {
        $mqtt->subscribe($filter, function (string $topic, string $payload) use ($handle) {
            try {
                $handle($topic, $payload);
            } catch (\Throwable $e) {
                Log::warning("Messaggio scartato su $topic: {$e->getMessage()}");
            }
        }, 1);

        $this->info("In ascolto su $filter");
    }
}
