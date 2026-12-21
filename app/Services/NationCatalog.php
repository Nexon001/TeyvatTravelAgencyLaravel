<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Itinerary;
use App\Models\Nation;

/**
 * The nations and their itineraries.
 *
 * The nations' story text lives in resources/data/nations.php. The itineraries live in the database (table
 * `itineraries`, managed by the Director) and are merged in here, in the same shape the file used, so the nation
 * pages, the home page and the booking page read them the same way as before.
 *
 * slugs() and name() only read the file, so they work before the database exists (routes are built from them).
 */
class NationCatalog
{
    /** @var array<string, array<string, mixed>>|null */
    private static ?array $prose = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $nations = null;

    /** @return array<string, array<string, mixed>> */
    private function prose(): array
    {
        return self::$prose ??= include resource_path('data/nations.php');
    }

    /** @return list<string> */
    public function slugs(): array
    {
        return array_keys($this->prose());
    }

    public function name(string $slug): ?string
    {
        return $this->prose()[$slug]['name'] ?? null;
    }

    /** @return array<string, array<string, mixed>> Every nation, each with its active itineraries from the database. */
    public function all(): array
    {
        if ($this->nations !== null) {
            return $this->nations;
        }

        $itineraries = Itinerary::query()->with(['stopsRelation' => fn ($q) => $q->orderBy('stop_order'), 'nationRecord'])
            ->withCount(['bookings as popularity_count' => fn ($q) => $q->where('status', Booking::STATUS_CONFIRMED)])
            ->active()->ordered()->get()->groupBy('nation');
        $gallery = Nation::query()->with('gallery')->get()->keyBy('slug');
        $nations = $this->prose();

        foreach ($nations as $slug => $nation) {
            $nations[$slug]['gallery_photos'] = $gallery->get($slug)?->gallery
                ->map(fn ($photo) => [
                    'src' => $photo->image,
                    'caption' => $photo->caption ?? ($nation['gallery'][$photo->sort_order - 1] ?? ''),
                ])->values()->all() ?? [];
            $nations[$slug]['itineraries'] = $itineraries->get($slug, collect())
                ->map(fn (Itinerary $itinerary) => $itinerary->toCatalogArray())
                ->values()
                ->all();
        }

        return $this->nations = $nations;
    }

    /** @return array<string, mixed>|null One nation's page data, or null for an unknown slug. */
    public function find(string $slug): ?array
    {
        return $this->all()[$slug] ?? null;
    }

    /**
     * Resolve an itinerary id such as "liyue-1" (or "liyue-featured", which the home page uses
     * for each nation's first itinerary).
     *
     * @return array{id: string, db_id: int, nation: string, nation_name: string, title: string, days: int, price: int, seats: int, min_travelers: int}|null
     */
    public function itinerary(string $id): ?array
    {
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $id)) {
            return null;
        }

        $query = Itinerary::query()->active();

        if (preg_match('/^([a-z]+)-featured$/', $id, $match)) {
            $itinerary = $query->whereHas('nationRecord', fn ($q) => $q->where('slug', $match[1]))->ordered()->first();
        } else {
            $itinerary = $query->where('slug', $id)->first();
        }

        $nationName = $itinerary ? $this->name($itinerary->nation) : null;

        if ($itinerary === null || $nationName === null) {
            return null;
        }

        return [
            'id' => $itinerary->slug,
            'db_id' => $itinerary->id,
            'nation' => $itinerary->nation,
            'nation_name' => $nationName,
            'title' => $itinerary->title,
            'days' => $itinerary->days,
            'price' => $itinerary->price,
            'seats' => $itinerary->seats,
            'min_travelers' => $itinerary->min_travelers,
        ];
    }
}
