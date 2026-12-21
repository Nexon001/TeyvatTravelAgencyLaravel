<?php

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('lists and filters registered accounts with booking counts', function () {
    $customer = User::factory()->create(['name' => 'Mira Traveller', 'email' => 'mira@example.com']);
    Booking::factory()->create(['user_id' => $customer->id, 'status' => Booking::STATUS_CONFIRMED]);

    $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['tab' => 'customers', 'csearch' => 'mira@example.com']))
        ->assertOk()->assertSee('Mira Traveller')
        ->assertViewHas('customers', fn ($rows) => $rows->total() === 1 && $rows->first()->bookings_count === 1);
});

it('creates a hosted payment link and records a paid transaction on refresh', function () {
    config(['services.paymongo.key' => 'sk_test_example', 'services.paymongo.mode' => 'test']);
    $booking = Booking::factory()->create(['status' => Booking::STATUS_CONFIRMED, 'total_price' => 12500]);
    Http::fake([
        'https://api.paymongo.com/v2/checkout_sessions' => Http::response(['data' => [
            'id' => 'cs_test', 'attributes' => ['checkout_url' => 'https://checkout.paymongo.com/test', 'livemode' => false],
        ]], 201),
        'https://api.paymongo.com/v1/checkout_sessions/cs_test' => Http::response(['data' => ['attributes' => ['payments' => [[
            'id' => 'pay_test', 'attributes' => ['status' => 'paid', 'amount' => 1250000, 'currency' => 'PHP', 'paid_at' => 1767225600],
        ]]]]]),
    ]);
    $admin = deskAdmin();

    $this->actingAs($admin)->post(route('admin.bookings.payment-link', $booking))->assertSessionHas('admin_status');
    expect($booking->fresh()->payment_mode)->toBe('test');
    $this->actingAs($admin)->post(route('admin.bookings.payment-refresh', $booking))->assertSessionHas('admin_status');
    expect($booking->fresh()->payment_id)->toBe('pay_test')
        ->and($booking->fresh()->paid_amount)->toBe(1250000);
    Http::assertSent(fn ($request) => $request->method() === 'POST'
        && $request['data']['attributes']['line_items'][0]['amount'] === 1250000
        && $request['data']['attributes']['payment_method_types'] === ['card', 'gcash']);
});

it('excludes test payments from live gross revenue', function () {
    Booking::factory()->create(['payment_mode' => 'live', 'paid_at' => now(), 'paid_amount' => 250000]);
    Booking::factory()->create(['payment_mode' => 'test', 'paid_at' => now(), 'paid_amount' => 100000]);

    $this->actingAs(deskAdmin())->get(route('admin.dashboard'))
        ->assertOk()->assertViewHas('paymentTotals', fn ($totals) => $totals['revenue'] === 250000 && $totals['testPayments'] === 100000);
});

it('opens the revenue tab and provides an overview chart on home', function () {
    $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['tab' => 'revenue']))
        ->assertOk()
        ->assertViewHas('activeTab', 'revenue')
        ->assertSee('Revenue overview')
        ->assertSee('Monthly revenue')
        ->assertSee('Test payments');
});
