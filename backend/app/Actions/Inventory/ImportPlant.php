<?php

namespace App\Actions\Inventory;

use App\Enums\Lot;
use App\Enums\Vendor;
use App\Models\Cabinet;
use App\Models\Point;

class ImportPlant
{
    public function handle(string $path): void
    {
        $f = fopen($path, 'r'); // PHP printa già da solo l'errore se il file non esiste senza far controlli come is_readable
        $h = fgetcsv($f, escape: '');

        while (($row = fgetcsv($f, escape: '')) !== false) {
            $r = (object) array_combine($h, $row);

            try {
                $this->importRow($r);
            } catch (\Exception $e) {
                throw new \Exception("Impossibile importare il punto $r->point_code", previous: $e);
            }
        }

        fclose($f);
    }

    /**
     * @param  object{lot: string, cabinet_code: string, cabinet_name: string, line: string, point_code: string, device_id: string, rated_power_w: string, lamp_type: string, lat: string, lng: string, pole_id: string}  $r
     */
    private function importRow(object $r): void
    {
        $lot = Lot::from($r->lot);
        $v = Vendor::fromLot($lot);

        $c = Cabinet::updateOrCreate(['code' => $r->cabinet_code], [
            'name' => $r->cabinet_name,
            'lot' => $lot,
        ]);

        if ($lot->isCabinetOnly()) {
            $c->device()->updateOrCreate(['vendor' => $v, 'external_id' => $c->code]);
        }

        $p = Point::updateOrCreate(['code' => $r->point_code], [
            'cabinet_id' => $c->id,
            'line' => (int) ltrim($r->line, 'L'), // nel DB è salvata come int
            'rated_power_w' => $r->rated_power_w,
            'lamp_type' => $r->lamp_type, // decodificato successivamente in /Enum/LampType
            'lat' => $r->lat,
            'lng' => $r->lng,
            'pole_code' => $r->pole_id,
        ]);

        if ($r->device_id !== '') {
            $p->device()->updateOrCreate(['vendor' => $v, 'external_id' => $r->device_id]);
        }
    }
}
