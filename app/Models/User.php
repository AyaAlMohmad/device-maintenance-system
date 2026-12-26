<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'manager_id', 'department', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @var list<int>|null
     */
    private ?array $memoizedLabIds = null;

    /**
     * Get the labs a technician was given access to.
     *
     * @return BelongsToMany<Lab, $this>
     */
    public function assignedLabs(): BelongsToMany
    {
        return $this->belongsToMany(Lab::class, 'lab_technician');
    }

    /**
     * Get the labs whose data the user may see: their own for supervisors, the
     * assigned labs of their supervisor for technicians. Null means every lab (admins).
     *
     * @return list<int>|null
     */
    public function accessibleLabIds(): ?array
    {
        if ($this->isAdmin()) {
            return null;
        }

        return $this->memoizedLabIds ??= match (true) {
            $this->scopeSupervisorId() === null => [],
            $this->isSupervisor() => Lab::where('supervisor_id', $this->id)->pluck('id')->all(),
            // A lab handed to another supervisor drops out even though the assignment remains.
            default => $this->assignedLabs()->where('labs.supervisor_id', $this->manager_id)->pluck('labs.id')->all(),
        };
    }

    public function canAccessLab(int $labId): bool
    {
        $labIds = $this->accessibleLabIds();

        return $labIds === null || in_array($labId, $labIds, true);
    }

    private function scopeSupervisorId(): ?int
    {
        return $this->isSupervisor() ? $this->id : $this->manager_id;
    }

    /**
     * Only technicians belong to a supervisor.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if (! $user->isTechnician()) {
                $user->manager_id = null;
            }
        });
    }

    /**
     * Get the supervisor the technician belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Get the technicians belonging to the supervisor.
     *
     * @return HasMany<User, $this>
     */
    public function technicians(): HasMany
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    /**
     * Get the labs supervised by the user.
     *
     * @return HasMany<Lab, $this>
     */
    public function labs(): HasMany
    {
        return $this->hasMany(Lab::class, 'supervisor_id');
    }

    /**
     * Get the faults reported by the user.
     *
     * @return HasMany<Fault, $this>
     */
    public function reportedFaults(): HasMany
    {
        return $this->hasMany(Fault::class, 'reported_by');
    }

    /**
     * Get the faults assigned to the user for repair.
     *
     * @return HasMany<Fault, $this>
     */
    public function assignedFaults(): HasMany
    {
        return $this->hasMany(Fault::class, 'assigned_to');
    }

    /**
     * Get the periodic maintenances assigned to the user.
     *
     * @return HasMany<Maintenance, $this>
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class, 'technician_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isSupervisor(): bool
    {
        return $this->role === UserRole::Supervisor;
    }

    public function isTechnician(): bool
    {
        return $this->role === UserRole::Technician;
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function withRole(Builder $query, UserRole $role): void
    {
        $query->where('role', $role);
    }

    /**
     * Limit the query to the technicians the actor works with: all of them for admins,
     * their own for supervisors, themself and their colleagues for technicians.
     *
     * @param  Builder<User>  $query
     * @param  int|null  $keepId  A technician to include regardless, such as the one already assigned.
     */
    #[Scope]
    protected function techniciansVisibleTo(Builder $query, User $actor, ?int $keepId = null): void
    {
        $query->where('role', UserRole::Technician);

        if ($actor->isAdmin()) {
            return;
        }

        $query->where(fn (Builder $query) => $query
            ->whereIn('id', array_filter([$actor->id, $keepId]))
            ->when($actor->scopeSupervisorId(), fn (Builder $query, int $supervisorId) => $query->orWhere('manager_id', $supervisorId)));
    }

    /**
     * Limit the query to the technicians the actor may give work to: technicians
     * may only take it on themselves.
     *
     * @param  Builder<User>  $query
     * @param  int|null  $keepId  A technician to include regardless, such as the one already assigned.
     */
    #[Scope]
    protected function techniciansAssignableBy(Builder $query, User $actor, ?int $keepId = null): void
    {
        if ($actor->isTechnician()) {
            $query->whereKey($actor->id);

            return;
        }

        $this->techniciansVisibleTo($query, $actor, $keepId);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'manager_id' => 'integer',
        ];
    }
}
