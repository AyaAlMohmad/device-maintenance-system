<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Arr;

/**
 * For fault forms: `occurred_at` is typed in the institute's timezone and stored in the application's.
 */
trait ReadsOccurrenceTime
{
    /**
     * @return list<mixed>
     */
    protected function occurredAtRules(): array
    {
        return ['nullable', 'bail', 'date', function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->parseOccurrence($value)->isFuture()) {
                $fail(__('messages.fault.occurred_in_future'));
            }
        }];
    }

    /**
     * Get the validated data ready to save; an empty time is left out.
     *
     * @return array<string, mixed>
     */
    public function faultData(): array
    {
        $data = Arr::except($this->validated(), 'occurred_at');

        if ($this->filled('occurred_at')) {
            $data['occurred_at'] = $this->parseOccurrence($this->input('occurred_at'));
        }

        return $data;
    }

    private function parseOccurrence(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, Setting::values()['timezone'])->setTimezone(config('app.timezone'));
    }
}
