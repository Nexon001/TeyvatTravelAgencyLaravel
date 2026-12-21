<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['nation_id', 'image', 'sort_order', 'caption'])]
class NationGallery extends Model
{
    protected $table = 'nation_gallery';

    public $timestamps = false;

    public function nation(): BelongsTo
    {
        return $this->belongsTo(Nation::class);
    }
}
