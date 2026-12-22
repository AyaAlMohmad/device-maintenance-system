<?php

namespace App\Models;

use Database\Factories\FaultTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description'])]
class FaultType extends Model
{
    /** @use HasFactory<FaultTypeFactory> */
    use HasFactory;

    /**
     * @return HasMany<Fault, $this>
     */
    public function faults(): HasMany
    {
        return $this->hasMany(Fault::class);
    }
}
