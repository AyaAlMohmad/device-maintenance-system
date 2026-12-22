<?php

namespace App\Models;

use App\Enums\CalibrationResult;
use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use Database\Factories\MaintenanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['device_id', 'technician_id', 'type', 'title', 'description', 'scheduled_date', 'interval_days', 'status', 'completed_at', 'result', 'cost', 'notes'])]
class Maintenance extends Model
{
    /** @use HasFactory<MaintenanceFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => MaintenanceType::Preventive->value,
        'status' => MaintenanceStatus::Scheduled->value,
    ];

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /**
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest()->oldest('id');
    }

    public function isCalibration(): bool
    {
        return $this->type === MaintenanceType::Calibration;
    }

    public function isOverdue(): bool
    {
        return $this->status === MaintenanceStatus::Scheduled && $this->scheduled_date->lt(today());
    }

    /**
     * Limit the query to scheduled maintenances whose date has passed.
     *
     * @param  Builder<Maintenance>  $query
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->where('status', MaintenanceStatus::Scheduled)->whereDate('scheduled_date', '<', today());
    }

    /**
     * Limit the query to scheduled maintenances due within the given number of days.
     *
     * @param  Builder<Maintenance>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query, int $days = 7): void
    {
        $query->where('status', MaintenanceStatus::Scheduled)
            ->whereDate('scheduled_date', '>=', today())
            ->whereDate('scheduled_date', '<=', today()->addDays($days));
    }

    /**
     * Apply the list filters sent by the maintenances index page.
     *
     * @param  Builder<Maintenance>  $query
     * @param  array{status?: string|null, type?: string|null, device_id?: int|string|null, technician_id?: int|string|null, overdue?: bool|string|null}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        foreach (['status', 'type', 'device_id', 'technician_id'] as $column) {
            $query->when($filters[$column] ?? null, fn (Builder $query, int|string $value) => $query->where($column, $value));
        }

        $query->when($filters['overdue'] ?? null, fn (Builder $query) => $query->overdue());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'completed_at' => 'datetime',
            'status' => MaintenanceStatus::class,
            'type' => MaintenanceType::class,
            'result' => CalibrationResult::class,
            'cost' => 'decimal:2',
        ];
    }
}
