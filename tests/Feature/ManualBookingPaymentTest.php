<?php

use App\Models\Booking;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records a full offline payment and includes it in revenue', function () {
    $booking = Booking::factory()->create(['total_price' => 12500]);
    $admin = deskAdmin();
    $this->actingAs($admin)->post(route('admin.bookings.payment-record', $booking), [
        'method' => 'cash', 'receipt' => 'OR-123', 'paid_on' => '2025-01-15',
    ])->assertRedirect()->assertSessionHas('admin_status');

    expect($booking->fresh()->payment_mode)->toBe('cash')
        ->and($booking->fresh()->paid_amount)->toBe(1250000)
        ->and($booking->fresh()->payment_id)->toBe('manual:cash:OR-123')
        ->and($booking->fresh()->paid_at)->not->toBeNull()
        ->and($booking->events()->where('event_type', 'payment_recorded')->count())->toBe(1)
        ->and(app(DashboardStats::class)->paymentTotals()['revenue'])->toBe(1250000);
});

it('does not record a payment for an unconfirmed or already paid booking', function (string $status, bool $paid) {
    $booking = Booking::factory()->status($status)->create([
        'total_price' => 1000, 'paid_at' => $paid ? now() : null,
    ]);
    $this->actingAs(deskAdmin())->post(route('admin.bookings.payment-record', $booking), [
        'method' => 'cash', 'receipt' => 'OR-1', 'paid_on' => '2025-01-15',
    ])->assertRedirect()->assertSessionHas('admin_error');
    expect($booking->fresh()->payment_mode)->toBeNull();
})->with([
    'pending' => [Booking::STATUS_PENDING, false],
    'paid' => [Booking::STATUS_CONFIRMED, true],
]);

it('rejects invalid receipt details and existing checkouts', function () {
    $booking = Booking::factory()->create(['total_price' => 1000, 'paymongo_checkout_id' => 'cs_existing']);
    $this->actingAs(deskAdmin())->post(route('admin.bookings.payment-record', $booking), [
        'method' => 'cash', 'receipt' => 'OR-2', 'paid_on' => '2025-01-15',
    ])->assertRedirect()->assertSessionHas('admin_error');
    $this->post(route('admin.bookings.payment-record', $booking), [
        'method' => 'unknown', 'receipt' => '', 'paid_on' => '2099-01-01',
    ])->assertSessionHasErrors(['method', 'receipt', 'paid_on']);
    expect($booking->fresh()->paid_at)->toBeNull();
});

it('prevents the same receipt from being recorded twice', function () {
    $first = Booking::factory()->create(['total_price' => 1000]);
    $second = Booking::factory()->create(['total_price' => 2000]);
    $admin = deskAdmin();
    $payment = ['method' => 'bank', 'receipt' => 'BANK-42', 'paid_on' => '2025-01-15'];

    $this->actingAs($admin)->post(route('admin.bookings.payment-record', $first), $payment)
        ->assertSessionHas('admin_status');
    $this->post(route('admin.bookings.payment-record', $second), $payment)
        ->assertSessionHas('admin_error');
    expect($second->fresh()->paid_at)->toBeNull();
});
