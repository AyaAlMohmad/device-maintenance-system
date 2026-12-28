<?php

namespace App\Models;

use App\Enums\FaultReportType;
use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use Database\Factories\FaultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['device_id', 'fault_type_id', 'report_type', 'occurred_at', 'reported_by', 'assigned_to', 'description', 'severity', 'status', 'resolution_notes', 'resolved_at'])]
class Fault extends Model
{
    /** @use HasFactory<FaultFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => FaultStatus::Pending->value,
        'report_type' => FaultReportType::Breakdown->value,
    ];

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return BelongsTo<FaultType, $this>
     */
    public function faultType(): BelongsTo
    {
        return $this->belongsTo(FaultType::class);
    }

    /**
     * Get the user who reported the fault.
     *
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * Get the technician responsible for repairing the fault.
     *
     * @return BelongsTo<User, $this>
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the corrective maintenances scheduled for the fault.
     *
     * @return HasMany<Maintenance, $this>
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    public function isBreakdown(): bool
    {
        return $this->report_type === FaultReportType::Breakdown;
    }

    /**
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->chaperone('commentable')->oldest()->oldest('id');
    }

    /**
     * Limit the query to faults that still need work.
     *
     * @param  Builder<Fault>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', FaultStatus::open());
    }

    /**
     * Apply the list filters sent by the faults index page.
     *
     * @param  Builder<Fault>  $query
     * @param  array{status?: string|null, severity?: string|null, device_id?: int|string|null, fault_type_id?: int|string|null, assigned_to?: int|string|null, report_type?: string|null}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        foreach (['status', 'severity', 'device_id', 'fault_type_id', 'assigned_to', 'report_type'] as $column) {
            $query->when($filters[$column] ?? null, fn (Builder $query, int|string $value) => $query->where($column, $value));
        }
    }

    /**
     * Whether the user may see the fault; the same rule as the `visibleTo` scope.
     *
     * Technicians see the faults assigned to or reported by them, and the
     * unassigned faults of their labs. Others see the faults of their labs.
     */
    public function isVisibleTo(User $user): bool
    {
        if (! $user->isTechnician()) {
            return $user->isAdmin() || $user->canAccessLab($this->device->lab_id);
        }

        return $this->assigned_to === $user->id
            || $this->reported_by === $user->id
            || ($this->assigned_to === null && $user->canAccessLab($this->device->lab_id));
    }

    /**
     * Limit the query to the faults the user may see.
     *
     * @param  Builder<Fault>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $labIds = $user->accessibleLabIds();

        if ($labIds === null) {
            return;
        }

        $inLabs = fn (Builder $query) => $query->whereHas('device', fn (Builder $query) => $query->whereIn('lab_id', $labIds));

        if (! $user->isTechnician()) {
            $inLabs($query);

            return;
        }

        $query->where(fn (Builder $query) => $query
            ->where('assigned_to', $user->id)
            ->orWhere('reported_by', $user->id)
            ->orWhere(fn (Builder $query) => $inLabs($query->whereNull('assigned_to'))));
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
            'fault_type_id' => 'integer',
            'reported_by' => 'integer',
            'assigned_to' => 'integer',
            'severity' => FaultSeverity::class,
            'report_type' => FaultReportType::class,
            'occurred_at' => 'datetime',
            'status' => FaultStatus::class,
            'resolved_at' => 'datetime',
        ];
    }
}
