<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'nation_name', 'description', 'hero_image'])]
class Nation extends Model
{
    /** The NATIONS table in the concept paper has no created_at / updated_at. */
    public $timestamps = false;

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function gallery(): HasMany
    {
        return $this->hasMany(NationGallery::class)->orderBy('sort_order');
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class);
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class);
    }
}
