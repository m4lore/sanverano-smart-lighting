<?php

namespace App\Data\Cabinets;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Data;

class PowerQuery extends Data
{
    public function __construct(
        #[DateFormat(DATE_ATOM)]
        public ?CarbonImmutable $since = null,
    ) {}

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'since.date_format' => 'Il parametro since deve essere una data come 2026-12-16T00:05:00+00:00.',
        ];
    }
}
