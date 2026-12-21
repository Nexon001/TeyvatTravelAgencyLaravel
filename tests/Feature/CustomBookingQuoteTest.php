<?php

use App\Mail\BookingDecisionMail;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('quotes a custom booking per traveller and notifies the customer', function () {
    Mail::fake();
    $booking = Booking::factory()->status(Booking::STATUS_PENDING)->create([
        'is_custom' => true, 'travelers' => 3, 'unit_price' => null, 'total_price' => null,
    ]);
    $this->actingAs(deskAdmin())->post(route('admin.bookings.quote', $booking), ['unit_price' => 8000])
        ->assertRedirect()->assertSessionHas('admin_status');
    expect($booking->fresh()->unit_price)->toBe(8000)
        ->and($booking->fresh()->total_price)->toBe(24000)
        ->and($booking->fresh()->status)->toBe(Booking::STATUS_PENDING);
    Mail::assertSent(BookingDecisionMail::class, fn ($mail) => $mail->kind === 'quote_ready');
});

it('does not change a package price or a paid custom booking', function (bool $custom, bool $paid) {
    Mail::fake();
    $booking = Booking::factory()->create([
        'is_custom' => $custom, 'total_price' => 1000, 'paid_at' => $paid ? now() : null,
    ]);
    $this->actingAs(deskAdmin())->post(route('admin.bookings.quote', $booking), ['unit_price' => 8000])
        ->assertSessionHas('admin_error');
    expect($booking->fresh()->total_price)->toBe(1000);
    Mail::assertNothingSent();
})->with([[false, false], [true, true]]);
