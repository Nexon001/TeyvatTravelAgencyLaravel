<?php

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Departure;
use App\Models\Inquiry;
use App\Models\Itinerary;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('provides the ERD tables and core columns', function () {
    foreach (['customers', 'nation_gallery', 'destinations', 'itinerary_stops', 'itinerary_schedules',
        'payments', 'passengers', 'invoices', 'invoice_items', 'inquiry_replies'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }
    expect(Schema::hasColumns('bookings', ['customer_id', 'schedule_id', 'reference_no',
        'number_of_travellers', 'price_per_person', 'total_amount']))->toBeTrue()
        ->and(Schema::hasColumns('itinerary_schedules', ['departure_date', 'return_date', 'total_slots', 'schedule_status']))->toBeTrue()
        ->and(Schema::hasColumns('itineraries', ['nation_id', 'itinerary_name', 'price_per_person', 'nights']))->toBeTrue();
});

it('keeps itinerary stops and schedule dates in their related tables', function () {
    $itinerary = Itinerary::factory()->create(['days' => 4, 'stops' => ['Harbour', 'Market']]);
    $schedule = Departure::factory()->create(['itinerary_id' => $itinerary->id, 'departs_on' => '2030-05-10']);
    expect($itinerary->fresh()->stops)->toBe(['Harbour', 'Market'])
        ->and($itinerary->stopsRelation()->first()->destination->destination_name)->toBe('Harbour')
        ->and($schedule->return_date)->toBe('2030-05-13');
    $itinerary->update(['days' => 5, 'stops' => ['Market', 'Harbour']]);
    expect($schedule->fresh()->return_date)->toBe('2030-05-14')
        ->and($itinerary->fresh()->stops)->toBe(['Market', 'Harbour']);
});

it('links contacts and stores payments, passengers and invoice lines separately', function () {
    $inquiry = Inquiry::factory()->create(['email' => 'ana@example.com']);
    $booking = Booking::factory()->create(['name' => 'Ana Reyes', 'email' => 'ana@example.com',
        'paid_at' => now(), 'paid_amount' => 125000, 'payment_mode' => 'cash', 'payment_id' => 'manual:cash:123']);
    $customer = Customer::where('email', 'ana@example.com')->firstOrFail();
    expect($booking->customer_id)->toBe($customer->id)
        ->and($inquiry->fresh()->customer_id)->toBe($customer->id)
        ->and($booking->payments()->first()->amount)->toBe('1250.00')
        ->and(app(DashboardStats::class)->paymentTotals()['revenue'])->toBe(125000);
    $booking->passengers()->create(['first_name' => 'Ana', 'last_name' => 'Reyes']);
    $invoice = $booking->invoices()->create(['invoice_number' => 'INV-1', 'issue_date' => '2030-05-01',
        'total_amount' => '1250.00', 'status' => 'paid']);
    $invoice->items()->create(['description' => 'Travel package', 'quantity' => 1, 'unit_price' => '1250.00', 'subtotal' => '1250.00']);
    expect($booking->passengers()->count())->toBe(1)
        ->and($invoice->fresh()->items()->first()->subtotal)->toBe('1250.00');
});

it('preserves legacy bookings, stops and payments during the ERD migration', function () {
    $original = DB::getDefaultConnection();
    config(['database.connections.erd_legacy_test' => [
        'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
    ]]);
    DB::setDefaultConnection('erd_legacy_test');

    try {
        $paths = collect(glob(database_path('migrations/*.php')))
            ->reject(fn ($path) => str_contains(basename($path), '2026_12_23_'))
            ->map(fn ($path) => 'database/migrations/'.basename($path))->values()->all();
        Artisan::call('migrate', ['--database' => 'erd_legacy_test', '--path' => $paths, '--force' => true]);
        $nation = DB::table('nations')->insertGetId(['slug' => 'liyue', 'nation_name' => 'Liyue', 'description' => 'A nation']);
        $itinerary = DB::table('itineraries')->insertGetId([
            'slug' => 'liyue-0', 'nation' => 'liyue', 'title' => 'Harbour tour', 'days' => 3,
            'price' => 1250, 'stops' => json_encode(['Harbour', 'Market']),
        ]);
        $departure = DB::table('departures')->insertGetId([
            'itinerary_id' => $itinerary, 'departs_on' => '2030-05-10', 'seats' => 10, 'min_travelers' => 2,
        ]);
        $booking = DB::table('bookings')->insertGetId([
            'reference' => 'TTS-ABC123', 'name' => 'Ana Reyes', 'email' => 'ana@example.com',
            'phone' => '12345678901', 'check_in' => '2030-05-10', 'check_out' => '2030-05-12',
            'days' => 3, 'departure_id' => $departure, 'itinerary_id' => $itinerary,
            'travelers' => 2, 'unit_price' => 1250, 'total_price' => 2500,
            'paid_at' => '2030-01-01 12:00:00', 'paid_amount' => 250000,
            'payment_mode' => 'cash', 'payment_id' => 'manual:cash:123',
        ]);
        Artisan::call('migrate', ['--database' => 'erd_legacy_test', '--force' => true]);
        expect(DB::table('bookings')->where('id', $booking)->value('schedule_id'))->toBe($departure)
            ->and(DB::table('itineraries')->where('id', $itinerary)->value('nation_id'))->toBe($nation)
            ->and(DB::table('itinerary_stops')->where('itinerary_id', $itinerary)->count())->toBe(2)
            ->and(DB::table('payments')->where('booking_id', $booking)->value('reference_no'))->toBe('manual:cash:123')
            ->and(DB::table('itinerary_schedules')->where('id', $departure)->value('return_date'))->toBe('2030-05-12');

        Artisan::call('migrate:rollback', ['--database' => 'erd_legacy_test', '--step' => 2, '--force' => true]);
        expect(DB::table('bookings')->where('id', $booking)->value('departure_id'))->toBe($departure)
            ->and(json_decode(DB::table('itineraries')->where('id', $itinerary)->value('stops'), true))->toBe(['Harbour', 'Market']);
    } finally {
        DB::setDefaultConnection($original);
        DB::purge('erd_legacy_test');
    }
});
