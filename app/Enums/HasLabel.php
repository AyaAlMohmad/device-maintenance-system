<?php

namespace App\Enums;

use Illuminate\Support\Str;

trait HasLabel
{
    /**
     * Get the translated label, e.g. `enums.device_status.working`.
     */
    public function label(): string
    {
        return __('enums.'.Str::snake(class_basename(self::class)).'.'.$this->value);
    }

    /**
     * Get the cases as a value => label map, ready for select inputs.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
