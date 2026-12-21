<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'user_id', 'type', 'note'])]
class BookingEvent extends Model
{
    /** The BOOKING_EVENTS table has created_at only. */
    const UPDATED_AT = null;

    /** What each event type is called on the traveller's timeline. */
    public const LABELS = [
        'booked' => 'Booking received',
        'confirmed' => 'Booking confirmed',
        'rescheduled' => 'Dates changed',
        'cancelled' => 'Booking cancelled',
    ];

    public function label(): string
    {
        return self::LABELS[$this->type] ?? ucfirst($this->type);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
