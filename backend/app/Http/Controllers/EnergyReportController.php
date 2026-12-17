<?php

namespace App\Http\Controllers;

use App\Actions\Report\BuildEnergyReport;
use App\Http\Resources\CabinetEnergyResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EnergyReportController extends Controller
{
    public function index(BuildEnergyReport $report): AnonymousResourceCollection
    {
        return CabinetEnergyResource::collection($report->handle())
            ->additional(['tolerance_percent' => config()->integer('sanverano.report.tolerance_percent')]);
    }
}
