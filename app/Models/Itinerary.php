<?php

namespace App\Models;

use App\Models\Concerns\MapsLegacyAttributes;
use Database\Factories\ItineraryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'slug', 'nation', 'title', 'days', 'price', 'tags', 'stops', 'description', 'image',
    'is_signature', 'is_active', 'sort_order', 'seats', 'min_travelers', 'itinerary_name', 'price_per_person', 'nation_id',
])]
class Itinerary extends Model
{
    /** @use HasFactory<ItineraryFactory> */
    use HasFactory, MapsLegacyAttributes;

    protected array $legacyColumns = [
        'title' => 'itinerary_name',
        'price' => 'price_per_person',
    ];

    private ?array $pendingStops = null;

    private ?string $pendingNation = null;

    protected static function booted(): void
    {
        static::saving(function (Itinerary $itinerary): void {
            if ($itinerary->pendingNation !== null) {
                $nation = Nation::firstOrCreate(
                    ['slug' => $itinerary->pendingNation],
                    ['nation_name' => ucfirst($itinerary->pendingNation), 'description' => ''],
                );
                $itinerary->nation_id = $nation->id;
                $itinerary->unsetRelation('nationRecord');
            }
            $itinerary->nights = max(0, (int) $itinerary->days - 1);
        });

        static::saved(function (Itinerary $itinerary): void {
            $itinerary->pendingNation = null;
            if ($itinerary->wasChanged('days')) {
                $itinerary->departures()->get()->each(fn (Departure $departure) => $departure->save());
            }
            if ($itinerary->pendingStops === null) {
                return;
            }
            $existing = $itinerary->stopsRelation()->orderBy('stop_order')->get()->groupBy('stop_name');
            $kept = [];
            foreach ($itinerary->pendingStops as $order => $name) {
                $stop = $existing->get($name)?->shift();
                if ($stop) {
                    $stop->update(['stop_order' => $order + 1]);
                } else {
                    $destination = $itinerary->nation_id
                        ? Destination::firstOrCreate(['nation_id' => $itinerary->nation_id, 'destination_name' => $name])
                        : null;
                    $stop = $itinerary->stopsRelation()->create([
                        'stop_name' => $name, 'stop_order' => $order + 1, 'destination_id' => $destination?->id,
                    ]);
                }
                $kept[] = $stop->id;
            }
            $itinerary->stopsRelation()->whereNotIn('id', $kept)->delete();
            $itinerary->pendingStops = null;
            $itinerary->unsetRelation('stopsRelation');
        });
    }

    public function setNationAttribute($value): void
    {
        $this->pendingNation = $value;
    }

    public function getNationAttribute(): ?string
    {
        return $this->pendingNation ?? $this->nationRecord?->slug;
    }

    public function setStopsAttribute($value): void
    {
        $this->pendingStops = array_values(is_array($value) ? $value : []);
    }

    public function getStopsAttribute(): array
    {
        return $this->pendingStops ?? ($this->exists
            ? ($this->relationLoaded('stopsRelation')
                ? $this->getRelation('stopsRelation')->pluck('stop_name')->all()
                : $this->stopsRelation()->orderBy('stop_order')->pluck('stop_name')->all())
            : []);
    }

    public function stopsRelation(): HasMany
    {
        return $this->hasMany(ItineraryStop::class);
    }

    public function nationRecord(): BelongsTo
    {
        return $this->belongsTo(Nation::class, 'nation_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days' => 'integer',
            'price_per_person' => 'integer',
            'is_signature' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'seats' => 'integer',
            'min_travelers' => 'integer',
        ];
    }

    /** Shown on the site and open to booking. */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** In the order they appear on the nation page. */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /** Links and forms use the slug, e.g. /book?itinerary=liyue-0. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getNightsAttribute(): int
    {
        return max(0, (int) $this->days - 1);
    }

    /** @return HasMany<Departure, $this> */
    public function departures(): HasMany
    {
        return $this->hasMany(Departure::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Departure::class, 'itinerary_id');
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * The same shape the itinerary had in resources/data/nations.php, so the nation pages, the home page
     * and the booking page keep working unchanged.
     *
     * @return array<string, mixed>
     */
    public function toCatalogArray(): array
    {
        return [
            'id' => $this->slug,
            'db_id' => $this->id,
            'nation' => $this->nation,
            'signature' => $this->is_signature,
            'title' => $this->title,
            'days' => $this->days,
            'nights' => $this->nights,
            'price' => $this->price,
            'tags' => (string) $this->tags,
            'stops' => $this->stops ?? [],
            'desc' => (string) $this->description,
            'image' => $this->image ?: 'images/nations/'.$this->nation.'-hero.jpg',
            'seats' => $this->seats,
            'popularity' => (int) ($this->popularity_count ?? 0),
            'min_travelers' => $this->min_travelers,
        ];
    }
}
