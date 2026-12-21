<?php

namespace App\Services;

use App\Mail\BookingDecisionMail;
use App\Models\Booking;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Emails a traveller about the Director's decision. A failed email never undoes the decision; it is reported. */
class BookingNotifier
{
    /** @return bool Whether the email was handed to the mail server. */
    public function tell(Booking $booking, string $kind, ?string $note = null): bool
    {
        try {
            Mail::to($booking->email)->send(new BookingDecisionMail($booking, $kind, $note));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
