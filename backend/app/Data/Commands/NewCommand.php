<?php

namespace App\Data\Commands;

use App\Enums\CommandAction;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Data;

class NewCommand extends Data
{
    public function __construct(
        public CommandAction $action,
        #[RequiredIf('action', CommandAction::Dim), IntegerType, Between(0, 100)]
        public ?int $value,
    ) {}

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'action.required' => 'Indica il comando da inviare.',
            'action.enum' => 'Il comando deve essere on, off o dim.',
            'value.required_if' => 'Indica il livello di regolazione.',
            'value.numeric' => 'Il livello di regolazione deve essere un numero intero.',
            'value.integer' => 'Il livello di regolazione deve essere un numero intero.',
            'value.between' => 'Il livello di regolazione deve essere tra 0 e 100.',
        ];
    }
}
