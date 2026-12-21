<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nation_id', 'destination_name', 'description'])]
class Destination extends Model
{
    public function nation(): BelongsTo
    {
        return $this->belongsTo(Nation::class);
    }

    public function stops(): HasMany
    {
        return $this->hasMany(ItineraryStop::class);
    }
}
