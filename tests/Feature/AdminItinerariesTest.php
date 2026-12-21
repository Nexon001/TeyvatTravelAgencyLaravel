<?php

use App\Models\Booking;
use App\Models\Departure;
use App\Models\Itinerary;
use App\Models\User;
use App\Services\ItineraryImage;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

function newItineraryPayload(array $overrides = []): array
{
    return array_merge([
        'nation' => 'sumeru',
        'title' => 'Rainforest Lantern Walk',
        'days' => 4,
        'price' => 15000,
        'tags' => 'Nature • Evenings',
        'description' => "A gentle walk under the canopy.\nBring a light jacket.",
        'stops' => "Sabzeruz Festival grounds\n\nGavireh Lajavard\nVanarana",
        'seats' => 8,
        'min_travelers' => 3,
        'is_active' => 1,
        'is_signature' => 1,
    ], $overrides);
}

/** Deletes the pictures the test uploaded (never the whole folder: it may hold the Director's real pictures). */
function removeUploadedPictures(): void
{
    foreach (Itinerary::query()->whereNotNull('image')->pluck('image') as $path) {
        if (str_starts_with($path, ItineraryImage::FOLDER.'/')) {
            File::delete(public_path($path));
        }
    }
}

$noGd = ! function_exists('imagecreatetruecolor');

// ---- who can use it ----------------------------------------------------------------------------

it('keeps guests and customers away from itinerary management', function () {
    $itinerary = Itinerary::factory()->create();
    $customer = User::factory()->create();

    $this->get(route('admin.itineraries.create'))->assertRedirect();
    $this->actingAs($customer)->get(route('admin.itineraries.create'))->assertForbidden();
    $this->actingAs($customer)->get(route('admin.itineraries.edit', $itinerary))->assertForbidden();
    $this->actingAs($customer)->post(route('admin.itineraries.store'), newItineraryPayload())->assertForbidden();
    $this->actingAs($customer)->put(route('admin.itineraries.update', $itinerary), newItineraryPayload())->assertForbidden();

    expect(Itinerary::count())->toBe(1);
});

// ---- the Itineraries tab -----------------------------------------------------------------------

it('lists every itinerary, on sale or not, with its departures and links to edit', function () {
    $on = Itinerary::factory()->inNation('liyue')->create(['title' => 'Harbor Evenings', 'price' => 18000, 'seats' => 12, 'min_travelers' => 4]);
    Itinerary::factory()->inNation('natlan')->inactive()->create(['title' => 'Hidden Trail']);
    Departure::factory()->create(['itinerary_id' => $on->id, 'departs_on' => BusinessDate::today()->addDays(30)->toDateString()]);

    $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['tab' => 'itineraries']))
        ->assertOk()
        ->assertSee('Harbor Evenings')
        ->assertSee('18,000')
        ->assertSee('12 / 4')
        ->assertSee('1 coming up')
        ->assertSee('On sale')
        ->assertSee('Hidden Trail')
        ->assertSee(route('admin.itineraries.edit', $on))
        ->assertSee(route('admin.itineraries.create'));
});

// ---- adding one --------------------------------------------------------------------------------

it('shows the add form', function () {
    $this->actingAs(deskAdmin())->get(route('admin.itineraries.create'))
        ->assertOk()
        ->assertSee('Add an itinerary')
        ->assertSee('name="nation"', false)
        ->assertSee('enctype="multipart/form-data"', false);
});

it('adds an itinerary: a readable address, the stops as a list, and the next place in its nation', function () {
    Itinerary::factory()->inNation('sumeru')->create(['sort_order' => 4]);

    $this->actingAs(deskAdmin())->post(route('admin.itineraries.store'), newItineraryPayload())
        ->assertRedirect(route('admin.dashboard', ['tab' => 'itineraries']))
        ->assertSessionHas('admin_status');

    $itinerary = Itinerary::where('itinerary_name', 'Rainforest Lantern Walk')->firstOrFail();

    expect($itinerary->slug)->toBe('sumeru-rainforest-lantern-walk')
        ->and($itinerary->nation)->toBe('sumeru')
        ->and($itinerary->days)->toBe(4)
        ->and($itinerary->price)->toBe(15000)
        ->and($itinerary->seats)->toBe(8)
        ->and($itinerary->min_travelers)->toBe(3)
        ->and($itinerary->is_active)->toBeTrue()
        ->and($itinerary->is_signature)->toBeTrue()
        ->and($itinerary->stops)->toBe(['Sabzeruz Festival grounds', 'Gavireh Lajavard', 'Vanarana'])
        ->and($itinerary->sort_order)->toBe(5)
        ->and($itinerary->image)->toBeNull();
});

it('gives a second itinerary with the same title its own address', function () {
    $admin = deskAdmin();

    $this->actingAs($admin)->post(route('admin.itineraries.store'), newItineraryPayload())->assertSessionDoesntHaveErrors();
    $this->actingAs($admin)->post(route('admin.itineraries.store'), newItineraryPayload())->assertSessionDoesntHaveErrors();

    expect(Itinerary::pluck('slug')->sort()->values()->all())->toBe(['sumeru-rainforest-lantern-walk', 'sumeru-rainforest-lantern-walk-2']);
});

it('puts a new itinerary on its nation page and on the booking page', function () {
    $this->actingAs(deskAdmin())->post(route('admin.itineraries.store'), newItineraryPayload());

    $this->get(route('sumeru'))->assertOk()->assertSee('Rainforest Lantern Walk');
    $this->get(route('booking', ['itinerary' => 'sumeru-rainforest-lantern-walk']))->assertOk()->assertSee('Rainforest Lantern Walk');
});

it('keeps an itinerary that is switched off off the site', function () {
    $this->actingAs(deskAdmin())->post(route('admin.itineraries.store'), newItineraryPayload(['is_active' => 0]));

    $this->get(route('sumeru'))->assertDontSee('Rainforest Lantern Walk');
    $this->getJson(route('booking.departures', 'sumeru-rainforest-lantern-walk'))->assertNotFound();
});

it('refuses an itinerary that does not make sense', function (array $overrides, string $field) {
    $overrides = array_map(fn ($value) => $value === 'LONG_LINE' ? str_repeat('x', 121) : $value, $overrides);

    $this->actingAs(deskAdmin())->post(route('admin.itineraries.store'), newItineraryPayload($overrides))->assertSessionHasErrors($field);

    expect(Itinerary::count())->toBe(0);
})->with([
    'no nation' => [['nation' => null], 'nation'],
    'unknown nation' => [['nation' => 'atlantis'], 'nation'],
    'no title' => [['title' => ''], 'title'],
    'title too short' => [['title' => 'ab'], 'title'],
    'title with a line break' => [['title' => "Two\nlines"], 'title'],
    'title too long' => [['title' => str_repeat('a', 151)], 'title'],
    'zero days' => [['days' => 0], 'days'],
    'too many days' => [['days' => 15], 'days'],
    'a fraction of a day' => [['days' => 2.5], 'days'],
    'negative price' => [['price' => -1], 'price'],
    'price too high' => [['price' => 1000001], 'price'],
    'price not a number' => [['price' => 'free'], 'price'],
    'no seats' => [['seats' => 0], 'seats'],
    'too many seats' => [['seats' => 201], 'seats'],
    'minimum above seats' => [['seats' => 4, 'min_travelers' => 5], 'min_travelers'],
    'tags with a line break' => [['tags' => "a\nb"], 'tags'],
    'description with a control character' => [['description' => "Nice\x07 trip"], 'description'],
    'description too long' => [['description' => str_repeat('a', 2001)], 'description'],
    'more than 12 stops' => [['stops' => implode("\n", range(1, 13))], 'stops'],
    'a stop that is too long' => [['stops' => 'LONG_LINE'], 'stops'],
    'negative position' => [['sort_order' => -1], 'sort_order'],
]);

it('treats the checkboxes as off when they are not sent', function () {
    $payload = newItineraryPayload();
    unset($payload['is_active'], $payload['is_signature']);

    $this->actingAs(deskAdmin())->post(route('admin.itineraries.store'), $payload)->assertSessionDoesntHaveErrors();

    expect(Itinerary::first())->is_active->toBeFalse()->is_signature->toBeFalse();
});

// ---- editing one -------------------------------------------------------------------------------

it('shows the edit form with the current values', function () {
    $itinerary = Itinerary::factory()->inNation('liyue')->create(['title' => 'Harbor Evenings', 'stops' => ['Stop one', 'Stop two'], 'price' => 18000]);

    $this->actingAs(deskAdmin())->get(route('admin.itineraries.edit', $itinerary))
        ->assertOk()
        ->assertSee('Edit Harbor Evenings')
        ->assertSee('value="18000"', false)
        ->assertSee("Stop one\nStop two")
        ->assertSee('Liyue');
});

it('saves changes and keeps the address and the nation', function () {
    $itinerary = Itinerary::factory()->inNation('liyue')->create(['slug' => 'liyue-old-address', 'title' => 'Old Title']);

    $this->actingAs(deskAdmin())
        ->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => null, 'title' => 'New Title', 'price' => 20000, 'is_signature' => 0]))
        ->assertRedirect(route('admin.dashboard', ['tab' => 'itineraries']));

    $itinerary->refresh();

    expect($itinerary->title)->toBe('New Title')
        ->and($itinerary->price)->toBe(20000)
        ->and($itinerary->slug)->toBe('liyue-old-address')
        ->and($itinerary->nation)->toBe('liyue')
        ->and($itinerary->is_signature)->toBeFalse();
});

it('does not let the nation be changed', function () {
    $itinerary = Itinerary::factory()->inNation('liyue')->create();

    $this->actingAs(deskAdmin())->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => 'natlan']))->assertSessionHasErrors('nation');

    expect($itinerary->fresh()->nation)->toBe('liyue');
});

it('switches an itinerary off and on again', function () {
    $itinerary = Itinerary::factory()->inNation('sumeru')->create(['title' => 'Rainforest Lantern Walk']);
    $admin = deskAdmin();

    $this->actingAs($admin)->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => null, 'is_active' => 0]));
    expect($itinerary->fresh()->is_active)->toBeFalse();
    $this->get(route('sumeru'))->assertDontSee('Rainforest Lantern Walk');

    $this->actingAs($admin)->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => null]));
    expect($itinerary->fresh()->is_active)->toBeTrue();
    $this->get(route('sumeru'))->assertSee('Rainforest Lantern Walk');
});

it('does not let the length change while there are upcoming bookings, but allows other edits', function () {
    $departure = makeDeparture([], ['days' => 3, 'nation' => 'sumeru']);
    Booking::factory()->forDeparture($departure, 2)->create();
    $itinerary = $departure->itinerary;
    $admin = deskAdmin();

    $this->actingAs($admin)->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => null, 'days' => 5]))->assertSessionHasErrors('days');
    expect($itinerary->fresh()->days)->toBe(3);

    $this->actingAs($admin)->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => null, 'days' => 3, 'price' => 99000]))->assertSessionDoesntHaveErrors();
    expect($itinerary->fresh()->price)->toBe(99000);
});

it('allows the length to change when the bookings are cancelled or already over', function () {
    $itinerary = Itinerary::factory()->inNation('sumeru')->create(['days' => 3]);
    Booking::factory()->status(Booking::STATUS_CANCELLED)->create(['itinerary_id' => $itinerary->id]);
    Booking::factory()->stay(BusinessDate::today()->subDays(10)->toDateString(), 3)->create(['itinerary_id' => $itinerary->id]);

    $this->actingAs(deskAdmin())->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => null, 'days' => 6]))->assertSessionDoesntHaveErrors();

    expect($itinerary->fresh()->days)->toBe(6);
});

it('does not change a booking already made when the price or title changes', function () {
    $departure = makeDeparture([], ['price' => 10000, 'title' => 'Before', 'nation' => 'sumeru']);
    $booking = Booking::factory()->forDeparture($departure, 2)->create();

    $this->actingAs(deskAdmin())->put(route('admin.itineraries.update', $departure->itinerary), newItineraryPayload(['nation' => null, 'title' => 'After', 'price' => 50000, 'days' => 3]));

    $booking->refresh();

    expect($booking->unit_price)->toBe(10000)
        ->and($booking->total_price)->toBe(20000)
        ->and($booking->itinerary_title)->toBe('Before');
});

// ---- the photo ---------------------------------------------------------------------------------

it('saves an uploaded photo as a fresh, smaller JPEG with a random name', function () {
    $file = UploadedFile::fake()->image('my photo.png', 2400, 1400);

    $this->actingAs(deskAdmin())->post(route('admin.itineraries.store'), newItineraryPayload(['image' => $file]))->assertSessionDoesntHaveErrors();

    $path = Itinerary::first()->image;

    try {
        expect($path)->toStartWith('images/itineraries/')->toEndWith('.jpg')->not->toContain('my photo');
        expect(File::exists(public_path($path)))->toBeTrue();

        [$width] = getimagesize(public_path($path));
        expect(getimagesize(public_path($path))['mime'])->toBe('image/jpeg')->and($width)->toBeLessThanOrEqual(1920);
    } finally {
        removeUploadedPictures();
    }
})->skip($noGd, 'The PHP GD extension is not enabled.');

it('shows the uploaded photo on the itinerary edit page and replaces it, deleting only its own old file', function () {
    $admin = deskAdmin();
    $this->actingAs($admin)->post(route('admin.itineraries.store'), newItineraryPayload(['image' => UploadedFile::fake()->image('a.jpg', 1000, 600)]));
    $itinerary = Itinerary::first();
    $first = $itinerary->image;

    // A seeded picture lives elsewhere: replacing it must never delete it.
    File::ensureDirectoryExists(public_path('images/nations'));
    File::put(public_path('images/nations/__keep_me_test.jpg'), 'seeded picture');
    $itinerary->update(['image' => 'images/nations/__keep_me_test.jpg']);
    File::put(public_path($first), 'x');

    try {
        $this->actingAs($admin)->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => null, 'image' => UploadedFile::fake()->image('b.jpg', 1000, 600)]))
            ->assertSessionDoesntHaveErrors();

        $second = $itinerary->fresh()->image;

        expect($second)->not->toBe('images/nations/__keep_me_test.jpg')
            ->and(File::exists(public_path($second)))->toBeTrue()
            ->and(File::exists(public_path('images/nations/__keep_me_test.jpg')))->toBeTrue();

        // Replacing an uploaded picture deletes the old uploaded file.
        $this->actingAs($admin)->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => null, 'image' => UploadedFile::fake()->image('c.jpg', 1000, 600)]));

        expect(File::exists(public_path($second)))->toBeFalse();
        $this->actingAs($admin)->get(route('admin.itineraries.edit', $itinerary))->assertSee(asset($itinerary->fresh()->image));
    } finally {
        removeUploadedPictures();
        File::delete([public_path('images/nations/__keep_me_test.jpg'), public_path($first)]);
    }
})->skip($noGd, 'The PHP GD extension is not enabled.');

it('keeps the current photo when no new one is chosen', function () {
    $itinerary = Itinerary::factory()->inNation('sumeru')->create(['image' => 'images/nations/sumeru-hero.jpg']);

    $this->actingAs(deskAdmin())->put(route('admin.itineraries.update', $itinerary), newItineraryPayload(['nation' => null]))->assertSessionDoesntHaveErrors();

    expect($itinerary->fresh()->image)->toBe('images/nations/sumeru-hero.jpg');
});

it('refuses a file that is not a real picture, or is too small or too big', function (string $case) {
    $file = match ($case) {
        'a text file named like a picture' => UploadedFile::fake()->createWithContent('photo.jpg', 'this is not a picture at all'),
        'a pdf' => UploadedFile::fake()->create('brochure.pdf', 100, 'application/pdf'),
        'a script' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
        'too small' => UploadedFile::fake()->image('small.jpg', 400, 300),
        'too heavy' => UploadedFile::fake()->image('big.jpg', 1200, 700)->size(3000),
        'a gif' => UploadedFile::fake()->image('anim.gif', 1200, 700),
    };

    $this->actingAs(deskAdmin())->post(route('admin.itineraries.store'), newItineraryPayload(['image' => $file]))->assertSessionHasErrors('image');

    expect(Itinerary::count())->toBe(0);
})->with(['a text file named like a picture', 'a pdf', 'a script', 'too small', 'too heavy', 'a gif'])
    ->skip($noGd, 'The PHP GD extension is not enabled.');

it('never deletes a picture outside its own folder', function () {
    File::put(public_path('images/__not_mine_test.jpg'), 'x');

    try {
        app(ItineraryImage::class)->delete('images/__not_mine_test.jpg');
        app(ItineraryImage::class)->delete('images/itineraries/../__not_mine_test.jpg');
        app(ItineraryImage::class)->delete(null);

        expect(File::exists(public_path('images/__not_mine_test.jpg')))->toBeTrue();
    } finally {
        File::delete(public_path('images/__not_mine_test.jpg'));
    }
});
