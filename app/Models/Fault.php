<?php

namespace App\Models;

use App\Enums\FaultSeverity;
use App\Enums\FaultStatus;
use Database\Factories\FaultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['device_id', 'fault_type_id', 'reported_by', 'assigned_to', 'description', 'severity', 'status', 'resolution_notes', 'resolved_at'])]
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
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest()->oldest('id');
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
     * @param  array{status?: string|null, severity?: string|null, device_id?: int|string|null, fault_type_id?: int|string|null, assigned_to?: int|string|null}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        foreach (['status', 'severity', 'device_id', 'fault_type_id', 'assigned_to'] as $column) {
            $query->when($filters[$column] ?? null, fn (Builder $query, int|string $value) => $query->where($column, $value));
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
            'severity' => FaultSeverity::class,
            'status' => FaultStatus::class,
            'resolved_at' => 'datetime',
        ];
    }
}
