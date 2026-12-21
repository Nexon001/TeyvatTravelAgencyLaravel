<?php

namespace App\Models;

use App\Models\Concerns\MapsLegacyAttributes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'user_id', 'type', 'note', 'event_type', 'description'])]
class BookingEvent extends Model
{
    use MapsLegacyAttributes;

    protected array $legacyColumns = ['type' => 'event_type', 'note' => 'description'];

    public const UPDATED_AT = null;

    /** What happened, in plain words, for the history list. */
    public const LABELS = [
        'booked' => 'Booking made',
        'email_confirmed' => 'Traveller confirmed their email',
        'confirmed' => 'Confirmed by the Director',
        'auto_confirmed' => 'Automatically confirmed',
        'payment_recorded' => 'Payment recorded',
        'demo_payment_simulated' => 'Demo payment simulated',
        'demo_payment_declined' => 'Demo payment declined',
        'customer_cancelled' => 'Cancelled by the traveller',
        'quote_updated' => 'Custom quote updated',
        'cancellation_requested' => 'Traveller asked to cancel',
        'cancellation_approved' => 'Cancellation approved',
        'cancellation_declined' => 'Cancellation declined',
        'cancelled' => 'Cancelled by the Director',
        'rescheduled' => 'Moved to another departure',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return self::LABELS[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }
}
