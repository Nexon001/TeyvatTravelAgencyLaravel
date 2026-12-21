<?php

namespace App\Models;

use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\CarbonImmutable;

#[Fillable([
    'customer_id', 'reference', 'name', 'email', 'phone', 'check_in', 'check_out',
    'days', 'is_custom', 'status', 'nation', 'itinerary', 'itinerary_title',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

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
        ];
    }

    protected function nights(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->days - 1));
    }

    /** Cancelled bookings no longer hold a slot. */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', '!=', 'cancelled');
    }

    /** Bookings whose stay touches any day between $from and $to (Y-m-d, inclusive). */
    public function scopeOverlapping(Builder $query, string $from, string $to): void
    {
        $query->where('check_in', '<=', $to)->where('check_out', '>=', $from);
    }

    /** Bookings that are not cancelled and whose stay has not ended yet. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->active()->where('check_out', '>=', CarbonImmutable::today()->toDateString());
    }

    /** Bookings that are not cancelled and whose stay is over. */
    public function scopeFinished(Builder $query): void
    {
        $query->active()->where('check_out', '<', CarbonImmutable::today()->toDateString());
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class)->oldest()->oldest('id');
    }

    public function startsOn(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->check_in);
    }

    public function endsOn(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->check_out);
    }

    public function isFinished(): bool
    {
        return $this->status !== 'cancelled' && $this->endsOn()->lt(CarbonImmutable::today());
    }

    /** What the traveller sees: the stored status, except that a stay that is over reads "Completed". */
    public function statusLabel(): string
    {
        return match (true) {
            $this->status === 'cancelled' => 'Cancelled',
            $this->isFinished() => 'Completed',
            $this->status === 'pending' => 'Awaiting confirmation',
            default => 'Confirmed',
        };
    }

    /** FR-24: a traveller may cancel only a booking the desk has not confirmed yet, and only before it starts. */
    public function isCancellableByCustomer(): bool
    {
        return in_array($this->status, (array) config('booking.customer_cancel_statuses'), true)
            && $this->startsOn()->gt(CarbonImmutable::today());
    }

    /** Whole days from today until check-in (0 = today, negative = already started). */
    public function daysUntilStart(): int
    {
        return (int) CarbonImmutable::today()->diffInDays($this->startsOn(), false);
    }
}
