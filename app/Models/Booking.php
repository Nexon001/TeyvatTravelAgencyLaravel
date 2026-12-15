<?php

namespace App\Models;

use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

#[Fillable([
    'reference', 'name', 'email', 'phone', 'check_in', 'check_out',
    'days', 'is_custom', 'status', 'nation', 'itinerary', 'itinerary_title',
    'confirmed_at', 'confirmation_expires_at',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /** Just booked: waiting for the traveller to open the link emailed to them. Holds the dates until it expires. */
    public const STATUS_UNVERIFIED = 'unverified';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_PENDING = 'pending';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [self::STATUS_UNVERIFIED, self::STATUS_CONFIRMED, self::STATUS_PENDING, self::STATUS_CANCELLED];

    /**
     * Dates are kept as plain Y-m-d strings (no datetime cast) on purpose.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_custom' => 'boolean',
            'days' => 'integer',
            'confirmed_at' => 'datetime',
            'confirmation_expires_at' => 'datetime',
        ];
    }

    protected function nights(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->days - 1));
    }

    /**
     * Bookings that hold a slot: not cancelled, and not an unconfirmed booking whose time to confirm has run out.
     * An expired booking stops counting the moment it expires, whether or not the cleanup command has run yet.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', '!=', self::STATUS_CANCELLED)
            ->where(function (Builder $query) {
                $query->where('status', '!=', self::STATUS_UNVERIFIED)
                    ->orWhere('confirmation_expires_at', '>', now());
            });
    }

    /** Unconfirmed bookings whose time to confirm has run out. */
    public function scopeExpiredUnconfirmed(Builder $query): void
    {
        $query->where('status', self::STATUS_UNVERIFIED)->where('confirmation_expires_at', '<=', now());
    }

    /** Still waiting for the email link, and the link still works. */
    public function isAwaitingConfirmation(): bool
    {
        return $this->status === self::STATUS_UNVERIFIED
            && $this->confirmation_expires_at !== null
            && $this->confirmation_expires_at->isFuture();
    }

    /**
     * The traveller opened the emailed link. A ready-made package becomes confirmed; a custom route becomes
     * "pending" for the team to review. One UPDATE decides it, so two clicks (or a click racing the expiry)
     * cannot both win. Returns false when the link was already used or has expired.
     */
    public function confirmByEmail(): bool
    {
        $changed = static::query()
            ->whereKey($this->getKey())
            ->where('status', self::STATUS_UNVERIFIED)
            ->where('confirmation_expires_at', '>', now())
            ->update([
                'status' => $this->is_custom ? self::STATUS_PENDING : self::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'confirmation_expires_at' => null,
                'updated_at' => now(),
            ]);

        $this->refresh();

        return $changed > 0;
    }

    /** The signed link in the confirmation email. It stops working when the booking's hold expires. */
    public function confirmationUrl(): string
    {
        return URL::temporarySignedRoute('booking.confirm', $this->confirmation_expires_at, ['booking' => $this->reference]);
    }

    /** Booking addresses use the reference (TTS-XXXXXX) instead of the row number. */
    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** Bookings whose stay touches any day between $from and $to (Y-m-d, inclusive). */
    public function scopeOverlapping(Builder $query, string $from, string $to): void
    {
        $query->where('check_in', '<=', $to)->where('check_out', '>=', $from);
    }
}
