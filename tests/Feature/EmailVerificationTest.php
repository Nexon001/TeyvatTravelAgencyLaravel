<?php

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

function unverifiedCustomer(string $email = 'ana@example.com'): User
{
    return User::factory()->unverified()->create(['email' => $email]);
}

function verifyUrl(User $user, ?string $hash = null): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->getKey(),
        'hash' => $hash ?? sha1($user->getEmailForVerification()),
    ]);
}

it('emails a verification link, once, when someone signs up', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Ana Reyes',
        'email' => 'newcomer@example.com',
        'password' => 'Long-Secret-123',
        'password_confirmation' => 'Long-Secret-123',
    ]);

    $user = User::where('email', 'newcomer@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
});

it('shows the notice page to an account that has not confirmed its email', function () {
    $user = unverifiedCustomer();

    $this->actingAs($user)->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('Confirm your email address')
        ->assertSee('ana@example.com')
        ->assertSee('Send the link again');
});

it('sends a confirmed account on to My bookings instead of the notice', function () {
    $this->actingAs(User::factory()->create())->get(route('verification.notice'))->assertRedirect(route('my-bookings'));
});

it('confirms the address when the emailed link is opened, and takes the customer to My bookings', function () {
    $user = unverifiedCustomer();

    $this->actingAs($user)->get(verifyUrl($user))
        ->assertRedirect(route('my-bookings'))
        ->assertSessionHas('my_bookings_status');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('attaches earlier guest bookings with that email to the account', function () {
    $user = unverifiedCustomer('Ana@Example.com');
    $mine = Booking::factory()->create(['email' => 'ana@example.com', 'user_id' => null]);
    $someoneElses = Booking::factory()->create(['email' => 'other@example.com', 'user_id' => null]);
    $owner = User::factory()->create();
    $alreadyOwned = Booking::factory()->create(['email' => 'ana@example.com', 'user_id' => $owner->id]);

    $this->actingAs($user)->get(verifyUrl($user))->assertRedirect();

    expect($mine->fresh()->user_id)->toBe($user->id)
        ->and($someoneElses->fresh()->user_id)->toBeNull()
        ->and($alreadyOwned->fresh()->user_id)->toBe($owner->id);
});

it('attaches guest bookings whenever an address is verified, whatever way it happens', function () {
    $user = unverifiedCustomer();
    $booking = Booking::factory()->create(['email' => 'ana@example.com', 'user_id' => null]);

    event(new Verified($user));

    expect($booking->fresh()->user_id)->toBe($user->id);
});

it('refuses a link with the wrong hash, or one meant for another account', function () {
    $user = unverifiedCustomer();
    $other = unverifiedCustomer('other@example.com');

    $this->actingAs($user)->get(verifyUrl($user, sha1('someone-else@example.com')))->assertForbidden();
    $this->actingAs($user)->get(verifyUrl($other))->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse()
        ->and($other->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('refuses a link that was not signed by the site', function () {
    $user = unverifiedCustomer();

    $this->actingAs($user)
        ->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))
        ->assertForbidden();
});

it('asks a guest who opens the link to log in first, and verifies nothing', function () {
    $user = unverifiedCustomer();

    $this->get(verifyUrl($user))->assertRedirect();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('sends the link again on request', function () {
    Notification::fake();
    $user = unverifiedCustomer();

    $this->actingAs($user)->post(route('verification.send'))
        ->assertRedirect()
        ->assertSessionHas('verification_status');

    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
});

it('allows only 6 resend requests a minute', function () {
    Notification::fake();
    $user = unverifiedCustomer();

    foreach (range(1, 6) as $i) {
        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
    }

    $this->actingAs($user)->post(route('verification.send'))->assertStatus(429);
});

it('does not send anything to an account that is already confirmed', function () {
    Notification::fake();

    $this->actingAs(User::factory()->create())->post(route('verification.send'))->assertRedirect(route('my-bookings'));

    Notification::assertNothingSent();
});
