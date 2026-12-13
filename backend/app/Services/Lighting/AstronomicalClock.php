<?php

namespace App\Services\Lighting;

use Carbon\CarbonImmutable;

class AstronomicalClock
{
    public function isLit(CarbonImmutable $at): bool
    {
        $c = config('sanverano.site');
        $t = $at->getTimestamp();
        $s = date_sun_info($t, $c['lat'], $c['lng']);

        return $t < $s['sunrise'] + $c['sunrise_offset_min'] * 60
            || $t >= $s['sunset'] + $c['sunset_offset_min'] * 60;
    }
}
