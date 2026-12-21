<?php

namespace App\Http\Controllers;

use App\Mail\BookingDeskNoticeMail;
use App\Models\Booking;
use App\Services\NationCatalog;
use App\Services\BookingNotifier;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Throwable;

/**
 * The page the emailed link opens. Opening the link only shows the booking; the button on it confirms.
 * (Mail programs often "open" links to scan them, and that must not confirm a booking by itself.)
 * Both routes are signed, so the link cannot be guessed or changed, and it dies when the hold expires.
 */
class BookingConfirmationController extends Controller
{
    public function __construct(private NationCatalog $catalog) {}

    public function show(Booking $booking): View
    {
        return $this->page($booking);
    }

    public function store(Booking $booking): View
    {
        if ($booking->confirmByEmail()) {
            if ($booking->status === Booking::STATUS_CONFIRMED) {
                app(BookingNotifier::class)->tell($booking, 'auto_confirmed');

                return $this->page($booking);
            }
            // The Director's desk is told there is a booking to confirm.
            try {
                Mail::to(config('agency.desk_email'))->send(new BookingDeskNoticeMail($booking, 'New booking to confirm'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $this->page($booking);
    }

    private function page(Booking $booking): View
    {
        $state = match (true) {
            $booking->isAwaitingConfirmation() => 'ready',
            $booking->status === Booking::STATUS_CONFIRMED => 'confirmed',
            $booking->status === Booking::STATUS_PENDING => 'review',
            default => 'expired',
        };

        return view('booking-confirm', [
            'state' => $state,
            'booking' => $booking,
            'nationName' => ($booking->nation ? $this->catalog->name($booking->nation) : null) ?? 'Teyvat',
            'confirmUrl' => $state === 'ready'
                ? URL::temporarySignedRoute('booking.confirm.store', $booking->confirmation_expires_at, ['booking' => $booking->reference])
                : null,
        ]);
    }
}
