<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\NationCatalog;
use App\Support\BusinessDate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent right after a booking: the traveller opens the link in it to confirm that the email address is theirs. */
class BookingConfirmationMail extends Mailable
{
    public function __construct(
        public Booking $booking,
        public string $confirmUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirm your booking '.$this->booking->reference,
            replyTo: [new Address(config('agency.desk_email'), config('app.name'))],
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.booking-confirmation',
            with: [
                'nationName' => ($this->booking->nation ? app(NationCatalog::class)->name($this->booking->nation) : null) ?? 'Teyvat',
                'holdUntil' => $this->booking->confirmation_expires_at
                    ->timezone(BusinessDate::zone())
                    ->format('F j, Y \\a\\t g:i A'),
            ],
        );
    }
}
