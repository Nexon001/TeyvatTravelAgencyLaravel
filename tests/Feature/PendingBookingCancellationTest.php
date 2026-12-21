<?php

use App\Mail\BookingDecisionMail;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('lets a customer cancel a pending booking and releases its seats', function () {
    Mail::fake();
    $customer = User::factory()->create();
    $departure = makeDeparture();
    $booking = Booking::factory()->forDeparture($departure, 2)->status(Booking::STATUS_PENDING)
        ->create(['user_id' => $customer->id, 'email' => $customer->email]);

    $this->actingAs($customer)->post(route('my-bookings.cancel', $booking), ['reason' => 'Plans changed.'])
        ->assertRedirect()->assertSessionHas('my_bookings_status');
    expect($booking->fresh()->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($booking->fresh()->cancelled_at)->not->toBeNull()
        ->and($departure->seatsLeft())->toBe(10)
        ->and($booking->events()->where('event_type', 'customer_cancelled')->count())->toBe(1);
    Mail::assertSent(BookingDecisionMail::class, fn ($mail) => $mail->kind === 'customer_cancelled');
});

it('continues to request a decision for confirmed bookings', function () {
    Mail::fake();
    $customer = User::factory()->create();
    $booking = Booking::factory()->create(['user_id' => $customer->id, 'email' => $customer->email]);
    $this->actingAs($customer)->post(route('my-bookings.cancel', $booking), ['reason' => 'Plans changed.'])
        ->assertSessionHas('my_bookings_status');
    expect($booking->fresh()->status)->toBe(Booking::STATUS_CANCELLATION_REQUESTED);
    Mail::assertNotSent(BookingDecisionMail::class);
});
