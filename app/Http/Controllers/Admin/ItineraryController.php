<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ItineraryRequest;
use App\Models\Booking;
use App\Models\Itinerary;
use App\Services\ItineraryImage;
use App\Services\NationCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

/** Manage travel packages while preserving itineraries with booking history. */
class ItineraryController extends Controller
{
    public function __construct(private NationCatalog $catalog, private ItineraryImage $images) {}

    public function create(): View
    {
        return view('admin.itineraries.form', [
            'itinerary' => new Itinerary([
                'days' => 3,
                'price' => 12500,
                'seats' => (int) config('booking.default_seats'),
                'min_travelers' => (int) config('booking.default_min_travelers'),
                'is_active' => true,
            ]),
            'nations' => $this->nations(),
            'creating' => true,
        ]);
    }

    public function store(ItineraryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $nation = $data['nation'];

        try {
            $image = $request->file('image') ? $this->images->store($request->file('image')) : null;
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        $itinerary = Itinerary::query()->create([
            'slug' => $this->newSlug($nation, $data['title']),
            'nation' => $nation,
            'title' => $data['title'],
            'days' => $data['days'],
            'price' => $data['price'],
            'tags' => $data['tags'] ?? null,
            'stops' => $request->stopLines(),
            'description' => $data['description'] ?? null,
            'image' => $image,
            'is_signature' => $request->boolean('is_signature'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'] ?? ((int) Itinerary::query()->whereHas('nationRecord', fn ($q) => $q->where('slug', $nation))->max('sort_order') + 1),
            'seats' => $data['seats'],
            'min_travelers' => $data['min_travelers'],
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'itineraries'])
            ->with('admin_status', 'Itinerary "'.$itinerary->title.'" added.');
    }

    public function edit(Itinerary $itinerary): View
    {
        return view('admin.itineraries.form', [
            'itinerary' => $itinerary,
            'nations' => $this->nations(),
            'creating' => false,
        ]);
    }

    public function destroy(Itinerary $itinerary): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($itinerary): bool {
            $itinerary = Itinerary::query()->lockForUpdate()->findOrFail($itinerary->id);
            $itinerary->departures()->lockForUpdate()->get();

            if ($itinerary->bookings()->exists() || Booking::query()
                ->whereHas('departure', fn ($query) => $query->where('itinerary_id', $itinerary->id))->exists()) {
                return false;
            }

            $itinerary->departures()->delete();
            $itinerary->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()->route('admin.dashboard', ['tab' => 'itineraries'])
                ->with('admin_error', 'Booking history exists. This itinerary cannot be deleted. Switch it off in Edit to hide it.');
        }

        if ($itinerary->image && ! Itinerary::query()->where('image', $itinerary->image)->exists()) {
            $this->images->delete($itinerary->image);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'itineraries'])
            ->with('admin_status', 'Itinerary deleted.');
    }

    public function feature(Itinerary $itinerary): RedirectResponse
    {
        $featured = DB::transaction(function () use ($itinerary): bool {
            $itineraries = Itinerary::query()->where('nation_id', $itinerary->nation_id)
                ->ordered()->lockForUpdate()->get();
            $selected = $itineraries->firstWhere('id', $itinerary->id);

            if (! $selected || ! $selected->is_active) {
                return false;
            }

            $itineraries->reject(fn (Itinerary $item) => $item->id === $selected->id)
                ->prepend($selected)->values()->each(function (Itinerary $item, int $position): void {
                    $item->update(['sort_order' => $position]);
                });

            return true;
        });

        return redirect()->route('admin.dashboard', ['tab' => 'itineraries'])
            ->with($featured ? 'admin_status' : 'admin_error', $featured
                ? 'Featured itinerary updated.'
                : 'Only an active itinerary can be featured.');
    }

    public function update(ItineraryRequest $request, Itinerary $itinerary): RedirectResponse
    {
        $data = $request->validated();
        $newImage = null;

        try {
            if ($request->file('image')) {
                $newImage = $this->images->store($request->file('image'));
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        $oldImage = $itinerary->image;

        $itinerary->update([
            'title' => $data['title'],
            'days' => $data['days'],
            'price' => $data['price'],
            'tags' => $data['tags'] ?? null,
            'stops' => $request->stopLines(),
            'description' => $data['description'] ?? null,
            'image' => $newImage ?? $oldImage,
            'is_signature' => $request->boolean('is_signature'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'] ?? $itinerary->sort_order,
            'seats' => $data['seats'],
            'min_travelers' => $data['min_travelers'],
        ]);

        if ($newImage !== null) {
            $this->images->delete($oldImage);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'itineraries'])
            ->with('admin_status', 'Itinerary "'.$itinerary->title.'" saved.');
    }

    /** @return array<string, string> slug => name */
    private function nations(): array
    {
        return collect($this->catalog->slugs())->mapWithKeys(fn (string $slug) => [$slug => $this->catalog->name($slug)])->all();
    }

    /** A readable, unused address for the new itinerary, like "liyue-harbor-evenings". */
    private function newSlug(string $nation, string $title): string
    {
        $base = Str::slug($nation.' '.$title) ?: $nation.'-itinerary';
        $slug = $base;

        for ($i = 2; Itinerary::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return Str::limit($slug, 80, '');
    }
}
