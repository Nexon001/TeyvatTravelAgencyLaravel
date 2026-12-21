<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A short note to the Director's desk that a booking needs a decision (to confirm, or a cancellation request). */
class BookingDeskNoticeMail extends Mailable
{
    public function __construct(
        public Booking $booking,
        public string $headline,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->headline.': '.$this->booking->reference,
            replyTo: [new Address($this->booking->email, $this->booking->name)],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.booking-desk-notice');
    }
}
