<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Rules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/** "Forgot password?": asks for an email address and mails a reset link to it. */
class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'email' => Rules::email(255),
            // Honeypot: hidden from people, so any value means a bot filled it in.
            'hp_website' => ['prohibited'],
        ]);

        // The visitor sees the same message whether or not the address has an account (and whether or not the mail
        // server hiccuped), so this form cannot be used to find out who is registered. Failures go to the log.
        try {
            Password::sendResetLink(['email' => $data['email']]);
        } catch (Throwable $e) {
            report($e);
        }

        return back()->with('password_status', 'If that email address has an account, we have sent a link to reset the password. The link works for '.config('auth.passwords.users.expire').' minutes. Check your spam folder if it does not arrive.');
    }
}
