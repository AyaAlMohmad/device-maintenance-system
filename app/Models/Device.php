<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Enums\FaultStatus;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['lab_id', 'name', 'type', 'brand', 'model', 'serial_number', 'specifications', 'purchase_date', 'expected_lifetime_years', 'status', 'notes'])]
class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => DeviceStatus::Working->value,
    ];

    /**
     * @return BelongsTo<Lab, $this>
     */
    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    /**
     * @return HasMany<Fault, $this>
     */
    public function faults(): HasMany
    {
        return $this->hasMany(Fault::class);
    }

    /**
     * @return HasMany<Maintenance, $this>
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    /**
     * Keep the retirement date in step with the purchase date and expected lifetime.
     */
    protected static function booted(): void
    {
        static::saving(function (Device $device): void {
            $device->retires_on = $device->purchase_date !== null && $device->expected_lifetime_years !== null
                ? $device->purchase_date->copy()->addYears($device->expected_lifetime_years)
                : null;
        });
    }

    /**
     * Get the days of operational life left; negative when the device is past its expected life.
     */
    public function remainingLifetimeDays(): ?int
    {
        return $this->retires_on === null ? null : (int) today()->diffInDays($this->retires_on, false);
    }

    /**
     * Get the share of the expected operational life already used, from 0 to 100.
     */
    public function lifetimeUsedPercentage(): ?int
    {
        if ($this->retires_on === null) {
            return null;
        }

        $totalDays = max(1, (int) $this->purchase_date->diffInDays($this->retires_on));

        return (int) min(100, max(0, round(($totalDays - $this->remainingLifetimeDays()) / $totalDays * 100)));
    }

    public function needsReplacement(int $withinDays = 90): bool
    {
        $remaining = $this->remainingLifetimeDays();

        return $remaining !== null && $remaining <= $withinDays;
    }

    /**
     * Limit the query to devices whose expected operational life ends within the given number of days.
     *
     * @param  Builder<Device>  $query
     */
    #[Scope]
    protected function nearingEndOfLife(Builder $query, int $days = 90): void
    {
        $query->whereDate('retires_on', '<=', today()->addDays($days));
    }

    /**
     * Derive the status from the device's open faults: being repaired, waiting for repair, or working.
     */
    public function refreshStatusFromFaults(): void
    {
        $this->update(['status' => match (true) {
            $this->faults()->where('status', FaultStatus::InProgress)->exists() => DeviceStatus::UnderMaintenance,
            $this->faults()->where('status', FaultStatus::Pending)->exists() => DeviceStatus::Faulty,
            default => DeviceStatus::Working,
        }]);
    }

    /**
     * Apply the list filters sent by the devices index page.
     *
     * @param  Builder<Device>  $query
     * @param  array{search?: string|null, lab_id?: int|string|null, status?: string|null, type?: string|null}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('serial_number', "%{$search}%")
            ))
            ->when($filters['lab_id'] ?? null, fn (Builder $query, int|string $labId) => $query->where('lab_id', $labId))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DeviceType::class,
            'status' => DeviceStatus::class,
            'purchase_date' => 'date',
            'retires_on' => 'date',
            'expected_lifetime_years' => 'integer',
        ];
    }
}
