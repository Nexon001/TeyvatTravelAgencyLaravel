<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Failed attempts allowed per email + IP before the login is locked for a minute. */
    private const MAX_ATTEMPTS = 5;

    /** Failed attempts allowed from one IP across all emails (password spraying), per window. */
    private const MAX_ATTEMPTS_PER_IP = 20;

    private const IP_DECAY_SECONDS = 600;

    public function authorize(): bool
    {
        return true;
    }

    /** Same address typed in a different case is the same account. */
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            // Capped so nobody can make the server hash a megabyte-long "password".
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Try to log in. A wrong email and a wrong password give the same message,
     * so the form never reveals which emails have an account.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // No "remember me": it would keep an administrator signed in past the idle timeout.
        if (! Auth::attempt($this->only('email', 'password'))) {
            RateLimiter::hit($this->throttleKey());
            RateLimiter::hit($this->ipThrottleKey(), self::IP_DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    private function ensureIsNotRateLimited(): void
    {
        $perAccount = RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS);
        $perIp = RateLimiter::tooManyAttempts($this->ipThrottleKey(), self::MAX_ATTEMPTS_PER_IP);

        if (! $perAccount && ! $perIp) {
            return;
        }

        event(new Lockout($this));

        $seconds = max(
            $perAccount ? RateLimiter::availableIn($this->throttleKey()) : 0,
            $perIp ? RateLimiter::availableIn($this->ipThrottleKey()) : 0,
        );

        throw ValidationException::withMessages([
            'email' => 'Too many login attempts. Please try again in '.$seconds.' seconds.',
        ]);
    }

    private function ipThrottleKey(): string
    {
        return 'login-ip|'.$this->ip();
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->input('email')).'|'.$this->ip());
    }
}
