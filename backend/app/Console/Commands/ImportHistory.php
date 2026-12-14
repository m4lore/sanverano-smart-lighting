<?php

namespace App\Console\Commands;

use App\Actions\Ingestion\IngestHistory;
use Illuminate\Console\Command;

class ImportHistory extends Command
{
    protected $signature = 'history:import';

    protected $description = 'Importa lo storico di 30 giorni passando dagli adapter dei fornitori';

    public function handle(IngestHistory $ingest): void
    {
        $this->info('Importazione dello storico in corso...');
        $n = $ingest->handle(config('sanverano.history_ndjson'));
        $this->table(['Nuove', 'Doppioni', 'Saltate (Lotto B)', 'Errori'], [array_values((array) $n)]);
    }
}
