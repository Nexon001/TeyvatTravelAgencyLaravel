<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

function resetUser(): User
{
    return User::factory()->create(['email' => 'ana@example.com', 'password' => 'Old-Password-1']);
}

function resetPayload(string $token, array $overrides = []): array
{
    return array_merge([
        'token' => $token,
        'email' => 'ana@example.com',
        'password' => 'Brand-New-Pass-42',
        'password_confirmation' => 'Brand-New-Pass-42',
    ], $overrides);
}

it('links to the reset page from the login pop-up', function () {
    $this->get(route('home'))->assertSee('href="'.route('password.request').'"', false);
});

it('shows the forgot-password page', function () {
    $this->get(route('password.request'))->assertOk()->assertSee('Forgot your password?')->assertSee('name="_token"', false);
});

it('emails a reset link to an account', function () {
    Notification::fake();
    $user = resetUser();

    $this->post(route('password.email'), ['email' => 'Ana@Example.com '])
        ->assertSessionHas('password_status')
        ->assertSessionDoesntHaveErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});

it('gives the same answer for an address that has no account, and sends nothing', function () {
    Notification::fake();
    resetUser();

    $this->post(route('password.email'), ['email' => 'ana@example.com']);
    $known = session('password_status');

    $this->post(route('password.email'), ['email' => 'nobody@example.com']);
    $unknown = session('password_status');

    expect($known)->toBeString()->not->toBeEmpty()
        ->and($unknown)->toBe($known);
    Notification::assertSentToTimes(User::first(), ResetPassword::class, 1);
    Notification::assertCount(1);
});

it('refuses a malformed address and a filled honeypot', function () {
    Notification::fake();

    $this->post(route('password.email'), ['email' => 'not-an-email'])->assertSessionHasErrors('email');
    $this->post(route('password.email'), ['email' => 'ana@example.com', 'hp_website' => 'http://spam.example'])->assertSessionHasErrors('hp_website');

    Notification::assertNothingSent();
});

it('allows only 5 reset requests a minute from one IP', function () {
    Notification::fake();

    foreach (range(1, 5) as $i) {
        $this->post(route('password.email'), ['email' => 'person'.$i.'@example.com'])->assertSessionDoesntHaveErrors();
    }

    $this->post(route('password.email'), ['email' => 'person6@example.com'])->assertStatus(429);
});

it('shows the reset page with the address filled in', function () {
    $this->get(route('password.reset', ['token' => 'abc123', 'email' => 'ana@example.com']))
        ->assertOk()
        ->assertSee('Choose a new password')
        ->assertSee('value="ana@example.com"', false)
        ->assertSee('value="abc123"', false);
});

it('changes the password with a valid link, then asks for a login', function () {
    $user = resetUser();
    $token = Password::createToken($user);
    $oldRememberToken = $user->remember_token;

    $this->post(route('password.store'), resetPayload($token))
        ->assertRedirect(route('home', ['auth' => 'login']))
        ->assertSessionHas('status');

    $user->refresh();

    expect(Hash::check('Brand-New-Pass-42', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe($oldRememberToken);
    $this->assertGuest();

    $this->postJson(route('login.store'), ['email' => 'ana@example.com', 'password' => 'Brand-New-Pass-42'])->assertOk();
});

it('signs the account out of its other sessions when the password changes', function () {
    config(['session.driver' => 'database']);
    $user = resetUser();
    $other = User::factory()->create();

    foreach ([$user, $other] as $account) {
        DB::table('sessions')->insert([
            'id' => 'session-of-'.$account->id,
            'user_id' => $account->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'x',
            'last_activity' => time(),
        ]);
    }

    $this->post(route('password.store'), resetPayload(Password::createToken($user)))->assertSessionDoesntHaveErrors();

    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $other->id)->exists())->toBeTrue();
});

it('rejects a weak new password and keeps the link usable', function () {
    $user = resetUser();
    $token = Password::createToken($user);

    $this->post(route('password.store'), resetPayload($token, ['password' => 'weak', 'password_confirmation' => 'weak']))
        ->assertSessionHasErrors('password');

    expect(Hash::check('Old-Password-1', $user->fresh()->password))->toBeTrue();

    $this->post(route('password.store'), resetPayload($token))->assertSessionDoesntHaveErrors();
});

it('rejects a password that was not typed twice the same way', function () {
    $token = Password::createToken(resetUser());

    $this->post(route('password.store'), resetPayload($token, ['password_confirmation' => 'Something-Else-99']))
        ->assertSessionHasErrors('password');
});

it('refuses a wrong, used or expired link with one message', function () {
    $user = resetUser();
    $message = 'This reset link is invalid or has expired. Please request a new one.';

    $this->post(route('password.store'), resetPayload('wrong-token'))->assertSessionHasErrors(['email' => $message]);

    $token = Password::createToken($user);
    $this->post(route('password.store'), resetPayload($token))->assertSessionDoesntHaveErrors();
    $this->post(route('password.store'), resetPayload($token, ['password' => 'Another-Pass-77', 'password_confirmation' => 'Another-Pass-77']))
        ->assertSessionHasErrors(['email' => $message]);

    $expired = Password::createToken($user);
    $this->travel(config('auth.passwords.users.expire') + 1)->minutes();
    $this->post(route('password.store'), resetPayload($expired, ['password' => 'Yet-Another-Pass-5', 'password_confirmation' => 'Yet-Another-Pass-5']))
        ->assertSessionHasErrors(['email' => $message]);

    $this->post(route('password.store'), resetPayload($token, ['email' => 'nobody@example.com']))->assertSessionHasErrors(['email' => $message]);
});

it('keeps people who are already logged in away from the reset pages', function () {
    $this->actingAs(resetUser())->get(route('password.request'))->assertRedirect();
});
