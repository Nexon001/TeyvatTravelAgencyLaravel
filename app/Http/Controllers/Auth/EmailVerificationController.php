<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Confirms that an account's email address belongs to its owner. */
class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('my-bookings')
            : view('auth.verify-email');
    }

    /** The link in the email: it only works for the logged-in account it was sent to. */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        // Marks the address verified and fires the Verified event (which attaches earlier bookings to the account).
        $request->fulfill();

        return redirect()->route('my-bookings')->with('my_bookings_status', 'Your email address is confirmed.');
    }

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('my-bookings');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('verification_status', 'We sent a new link. Check your inbox and your spam folder.');
    }
}
