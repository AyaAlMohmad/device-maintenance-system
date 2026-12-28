<?php

namespace App\Models;

use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description'])]
class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    /**
     * @return HasMany<Lab, $this>
     */
    public function labs(): HasMany
    {
        return $this->hasMany(Lab::class);
    }

    /**
     * Limit the query to the departments of the labs the user may see; admins see all.
     *
     * @param  Builder<Department>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $labIds = $user->accessibleLabIds();

        if ($labIds !== null) {
            $query->whereHas('labs', fn (Builder $query) => $query->whereIn('id', $labIds));
        }
    }
}
