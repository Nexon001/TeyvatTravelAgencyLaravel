<?php

use App\Models\Booking;
use App\Models\User;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['booking.demo_payments' => true]);
});

it('runs a simulated customer checkout without recording real revenue', function (string $method) {
    $user = User::factory()->create();
    $booking = Booking::factory()->create(['user_id' => $user->id, 'total_price' => 12500]);
    $this->actingAs($user)->get(route('my-bookings'))->assertOk()->assertSee('Try demo payment');
    $this->get(route('my-bookings.demo-payment', $booking))->assertOk()->assertSee('Demo checkout');
    $this->post(route('my-bookings.demo-payment.store', $booking), ['method' => $method, 'outcome' => 'success'])
        ->assertRedirect()->assertSessionHas('my_bookings_status');
    expect($booking->fresh()->paid_at)->toBeNull()
        ->and($booking->demoPayment()->first()->payment_method)->toBe($method)
        ->and(app(DashboardStats::class)->paymentTotals()['revenue'])->toBe(0);
    $this->get(route('my-bookings'))->assertOk()->assertSee('Demo payment successful');
    $this->post(route('my-bookings.demo-payment.store', $booking), ['method' => $method, 'outcome' => 'success'])
        ->assertSessionHas('demo_status');
    expect($booking->payments()->where('mode', 'demo')->count())->toBe(1);
})->with(['visa', 'mastercard', 'gcash']);

it('lets the director demonstrate a declined attempt and retry for a guest booking', function () {
    $booking = Booking::factory()->create(['total_price' => 2500]);
    $this->actingAs(deskAdmin())->get(route('admin.bookings.demo-payment', $booking))->assertOk();
    $this->post(route('admin.bookings.demo-payment.store', $booking), ['method' => 'gcash', 'outcome' => 'declined'])
        ->assertSessionHas('demo_status');
    expect($booking->demoPayment()->first())->toBeNull();
    $this->post(route('admin.bookings.demo-payment.store', $booking), ['method' => 'gcash', 'outcome' => 'success'])
        ->assertRedirect(route('admin.bookings.show', $booking));
    $this->get(route('admin.bookings.show', $booking))->assertOk()->assertSee('Demo successful');
    expect($booking->payments()->where('mode', 'demo')->count())->toBe(2);
});

it('keeps demo checkout unavailable when disabled or when a booking is not confirmed', function () {
    $user = User::factory()->create();
    $booking = Booking::factory()->status(Booking::STATUS_PENDING)->create(['user_id' => $user->id, 'total_price' => 1000]);
    $this->actingAs($user)->post(route('my-bookings.demo-payment.store', $booking), ['method' => 'visa', 'outcome' => 'success'])
        ->assertSessionHas('demo_status');
    expect($booking->payments()->count())->toBe(0);
    config(['booking.demo_payments' => false]);
    $this->get(route('my-bookings.demo-payment', $booking))->assertNotFound();
});

it('shows simulated collections in the dashboard and revenue tab with real totals separate', function () {
    $booking = Booking::factory()->create(['total_price' => 59600]);
    Booking::factory()->create(['payment_mode' => 'cash', 'paid_at' => now(), 'paid_amount' => 250000]);
    $admin = deskAdmin();
    $this->actingAs($admin)->get(route('admin.bookings.checkout', $booking))
        ->assertOk()->assertSee('School demo')->assertSee('PayMongo checkout');
    $this->post(route('admin.bookings.checkout.store', $booking), [
        'provider' => 'demo', 'method' => 'visa', 'outcome' => 'declined',
    ])->assertSessionHas('demo_status');
    $this->post(route('admin.bookings.checkout.store', $booking), [
        'provider' => 'demo', 'method' => 'gcash', 'outcome' => 'success',
    ])->assertRedirect(route('admin.bookings.show', $booking));
    $stats = app(DashboardStats::class);
    expect($stats->paymentTotals()['revenue'])->toBe(250000)
        ->and($stats->paymentTotals()['demoRevenue'])->toBe(5960000)
        ->and($stats->paymentTotals()['displayRevenue'])->toBe(6210000)
        ->and(array_sum(array_column($stats->monthlyRevenue(), 'demoAmount')))->toBe(5960000)
        ->and(array_sum(array_column($stats->monthlyRevenue(), 'amount')))->toBe(6210000);
    $this->get(route('admin.dashboard', ['tab' => 'revenue']))
        ->assertOk()->assertSee('Demo revenue')->assertSee('Combined total')->assertSee('59,600.00');
});
