<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\NationCatalog;
use App\Support\BusinessDate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells a traveller what the Director decided about their booking. */
class BookingDecisionMail extends Mailable
{
    public const KINDS = ['confirmed', 'auto_confirmed', 'customer_cancelled', 'quote_ready', 'cancellation_approved', 'cancellation_declined', 'cancelled', 'rescheduled'];

    public function __construct(
        public Booking $booking,
        public string $kind,
        public ?string $note = null,
    ) {}

    public function envelope(): Envelope
    {
        $reference = $this->booking->reference;

        return new Envelope(
            subject: match ($this->kind) {
                'confirmed', 'auto_confirmed' => 'Your booking '.$reference.' is confirmed',
                'cancellation_approved' => 'Your cancellation of '.$reference.' is approved',
                'cancellation_declined' => 'About your cancellation request for '.$reference,
                'cancelled' => 'Your booking '.$reference.' was cancelled',
                'customer_cancelled' => 'Your booking '.$reference.' was cancelled',
                'quote_ready' => 'Your custom quote for '.$reference,
                'rescheduled' => 'Your booking '.$reference.' has new dates',
                default => 'Your booking '.$reference,
            },
            replyTo: [new Address(config('agency.desk_email'), config('app.name'))],
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.booking-decision',
            with: [
                'nationName' => ($this->booking->nation ? app(NationCatalog::class)->name($this->booking->nation) : null) ?? 'Teyvat',
                'zone' => BusinessDate::zone(),
            ],
        );
    }
}
