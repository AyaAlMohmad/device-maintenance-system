<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    private const CACHE_KEY = 'settings';

    public const DEFAULTS = [
        'institute_name' => 'معهد تقانة الحاسوب - حمص',
        'email' => null,
        'phone' => null,
        'timezone' => 'Asia/Damascus',
    ];

    public const TIMEZONES = [
        'Asia/Damascus',
        'Asia/Beirut',
        'Asia/Amman',
        'Asia/Baghdad',
        'Asia/Riyadh',
        'Europe/Istanbul',
        'UTC',
    ];

    /**
     * Get every setting, using the default for those that were never saved.
     *
     * @return array<string, string|null>
     */
    public static function values(): array
    {
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array => self::query()->pluck('value', 'key')->all());
        } catch (QueryException) {
            // The settings table does not exist until the migrations have run.
            return self::DEFAULTS;
        }

        return [...self::DEFAULTS, ...$stored];
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function store(array $values): void
    {
        foreach ($values as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }
}
