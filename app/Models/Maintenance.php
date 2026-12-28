<?php

namespace App\Models;

use App\Enums\CalibrationResult;
use App\Enums\MaintenanceCategory;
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

#[Fillable(['device_id', 'fault_id', 'spare_parts', 'technician_id', 'type', 'category', 'title', 'description', 'scheduled_date', 'interval_days', 'status', 'completed_at', 'result', 'performed_by', 'cost', 'notes'])]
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
     * Get the fault the corrective maintenance repairs.
     *
     * @return BelongsTo<Fault, $this>
     */
    public function fault(): BelongsTo
    {
        return $this->belongsTo(Fault::class);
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
        return $this->morphMany(Comment::class, 'commentable')->chaperone('commentable')->oldest()->oldest('id');
    }

    /**
     * Drop the details that do not apply to the maintenance's type.
     */
    protected static function booted(): void
    {
        static::saving(function (Maintenance $maintenance): void {
            if ($maintenance->type !== MaintenanceType::Preventive) {
                $maintenance->category = null;
            }

            if (! $maintenance->isCalibration()) {
                $maintenance->performed_by = null;
            }

            // Only corrective work repairs a fault, and only one of the same device.
            if ($maintenance->fault_id !== null && (
                $maintenance->type !== MaintenanceType::Corrective
                || ($maintenance->isDirty('device_id') && $maintenance->fault()->value('device_id') !== $maintenance->device_id)
            )) {
                $maintenance->fault_id = null;
            }
        });
    }

    public function isCalibration(): bool
    {
        return $this->type === MaintenanceType::Calibration;
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen() && $this->scheduled_date->lt(today());
    }

    /**
     * Limit the query to unfinished maintenances whose date has passed.
     *
     * @param  Builder<Maintenance>  $query
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->whereIn('status', MaintenanceStatus::open())->whereDate('scheduled_date', '<', today());
    }

    /**
     * Limit the query to unfinished maintenances due within the given number of days.
     *
     * @param  Builder<Maintenance>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query, int $days = 7): void
    {
        $query->whereIn('status', MaintenanceStatus::open())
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
     * Whether the user may see the maintenance; the same rule as the `visibleTo` scope.
     *
     * Technicians see only the work assigned to them. Others see the work of their labs.
     */
    public function isVisibleTo(User $user): bool
    {
        if ($user->isTechnician()) {
            return $this->technician_id === $user->id;
        }

        return $user->isAdmin() || $user->canAccessLab($this->device->lab_id);
    }

    /**
     * Limit the query to the maintenances the user may see.
     *
     * @param  Builder<Maintenance>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->isTechnician()) {
            $query->where('technician_id', $user->id);

            return;
        }

        $labIds = $user->accessibleLabIds();

        if ($labIds !== null) {
            $query->whereHas('device', fn (Builder $query) => $query->whereIn('lab_id', $labIds));
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_id' => 'integer',
            'fault_id' => 'integer',
            'technician_id' => 'integer',
            'scheduled_date' => 'date',
            'completed_at' => 'datetime',
            'status' => MaintenanceStatus::class,
            'type' => MaintenanceType::class,
            'category' => MaintenanceCategory::class,
            'result' => CalibrationResult::class,
            'cost' => 'decimal:2',
        ];
    }
}
