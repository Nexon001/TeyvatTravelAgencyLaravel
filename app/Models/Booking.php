<?php

namespace App\Models;

use App\Models\Concerns\MapsLegacyAttributes;
use App\Services\BookingInvoices;
use App\Support\BusinessDate;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

#[Fillable([
    'reference', 'name', 'email', 'phone', 'check_in', 'check_out',
    'days', 'is_custom', 'status', 'nation', 'itinerary', 'itinerary_title',
    'confirmed_at', 'confirmation_expires_at',
    'user_id', 'itinerary_id', 'departure_id', 'travelers', 'unit_price', 'total_price',
    'customer_id', 'schedule_id', 'reference_no', 'contact_person', 'contact_email', 'contact_number',
    'number_of_travellers', 'price_per_person', 'total_amount',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, MapsLegacyAttributes;

    protected array $legacyColumns = [
        'reference' => 'reference_no',
        'name' => 'contact_person',
        'email' => 'contact_email',
        'phone' => 'contact_number',
        'departure_id' => 'schedule_id',
        'travelers' => 'number_of_travellers',
        'unit_price' => 'price_per_person',
        'total_price' => 'total_amount',
    ];

    protected static function booted(): void
    {
        static::saving(function (Booking $booking): void {
            if ($booking->contact_email && $booking->contact_person
                && (! $booking->exists || $booking->isDirty(['contact_email', 'contact_person', 'contact_number', 'user_id']))) {
                $booking->customer_id = Customer::forContact(
                    $booking->contact_person, $booking->contact_email, $booking->contact_number, $booking->user_id,
                )->id;
            }
        });

        static::saved(function (Booking $booking): void {
            if (! $booking->paid_at || $booking->paid_amount === null
                || (! $booking->wasRecentlyCreated && ! $booking->wasChanged(['paid_at', 'paid_amount', 'payment_id', 'payment_mode']))) {
                return;
            }
            $cents = (int) $booking->paid_amount;
            $mode = $booking->payment_mode;
            $booking->payments()->updateOrCreate(
                ['reference_no' => $booking->payment_id],
                [
                    'amount' => intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT),
                    'payment_date' => $booking->paid_at, 'payment_status' => 'paid',
                    'payment_method' => in_array($mode, ['live', 'test'], true) ? 'online' : ($mode ?? 'other'),
                    'mode' => $mode,
                ],
            );
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function demoPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('mode', 'demo')->where('payment_status', 'simulated');
    }

    public function canStartDemoPayment(): bool
    {
        return config('booking.demo_payments') && $this->status === self::STATUS_CONFIRMED
            && $this->total_price > 0 && ! $this->paid_at && ! $this->paymongo_link_id
            && ! $this->paymongo_checkout_id && ! $this->demoPayment;
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(Passenger::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Just booked: waiting for the traveller to open the link emailed to them. Holds the seats until it expires. */
    public const STATUS_UNVERIFIED = 'unverified';

    /** Email confirmed: waiting for the Director to confirm the booking. */
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    /** The customer asked to cancel; the seats stay held until the Director decides. */
    public const STATUS_CANCELLATION_REQUESTED = 'cancellation_requested';

    public const STATUS_CANCELLED = 'cancelled';

    public const MANUAL_PAYMENT_MODES = ['cash', 'bank', 'gcash', 'other'];

    public const STATUSES = [
        self::STATUS_UNVERIFIED,
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLATION_REQUESTED,
        self::STATUS_CANCELLED,
    ];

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
            'number_of_travellers' => 'integer',
            'price_per_person' => 'integer',
            'total_amount' => 'integer',
            'confirmed_at' => 'datetime',
            'confirmation_expires_at' => 'datetime',
            'director_confirmed_at' => 'datetime',
            'cancellation_requested_at' => 'datetime',
            'cancellation_decided_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'paid_at' => 'datetime',
            'paid_amount' => 'integer',
        ];
    }

    protected function nights(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->days - 1));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Itinerary, $this> */
    public function itineraryModel(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class, 'itinerary_id');
    }

    /** @return BelongsTo<Departure, $this> */
    public function departure(): BelongsTo
    {
        return $this->belongsTo(Departure::class, 'schedule_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Departure::class, 'schedule_id');
    }

    /** @return HasMany<BookingEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class)->orderBy('id');
    }

    /** Adds a line to the booking's history. $by is the Director who did it (empty for the traveller or the system). */
    public function record(string $type, ?User $by = null, ?string $note = null): void
    {
        $this->events()->create(['type' => $type, 'user_id' => $by?->getKey(), 'note' => $note]);
    }

    /** The css-friendly name of the status, e.g. "cancellation_requested". */
    public function statusSlug(): string
    {
        return (string) $this->status;
    }

    /** Needs the Director to do something: confirm it, or answer a cancellation request. */
    public function needsDecision(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CANCELLATION_REQUESTED], true);
    }

    /**
     * Bookings that hold seats: not cancelled, and not an unconfirmed booking whose time to confirm has run out.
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

    /** What the traveller sees, in plain words. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_UNVERIFIED => 'Waiting for email confirmation',
            self::STATUS_PENDING => 'Waiting for the Director',
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_CANCELLATION_REQUESTED => 'Cancellation requested',
            self::STATUS_CANCELLED => 'Cancelled',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Confirm the email, then approve roomy departures automatically.
     * Returns false when the link was already used or has expired.
     */
    public function confirmByEmail(): bool
    {
        $changed = DB::transaction(function (): bool {
            $departure = $this->departure_id && ! $this->is_custom
                ? Departure::query()->lockForUpdate()->find($this->departure_id)
                : null;

            $changed = static::query()
                ->whereKey($this->getKey())
                ->where('status', self::STATUS_UNVERIFIED)
                ->where('confirmation_expires_at', '>', now())
                ->update([
                    'status' => self::STATUS_PENDING,
                    'confirmed_at' => now(),
                    'confirmation_expires_at' => null,
                    'updated_at' => now(),
                ]);

            if (! $changed) {
                return false;
            }

            $this->refresh();
            $this->record('email_confirmed');

            if ($departure && (int) $this->departure_id === (int) $departure->id
                && ! $this->is_custom && $departure->isBookable()
                && $departure->seatsTaken() <= $departure->seats
                && $departure->seatsLeft() > max(0, (int) config('booking.low_seats_threshold'))) {
                $this->forceFill(['status' => self::STATUS_CONFIRMED])->save();
                $this->record('auto_confirmed');
            }

            return true;
        });

        $this->refresh();

        if ($changed) {
            app(BookingInvoices::class)->sync($this);
        }

        return $changed;
    }

    /** The Director confirms a booking whose email is already confirmed. */
    public function confirmByDirector(User $by): bool
    {
        $changed = static::query()
            ->whereKey($this->getKey())
            ->where('status', self::STATUS_PENDING)
            ->update([
                'status' => self::STATUS_CONFIRMED,
                'director_confirmed_at' => now(),
                'confirmed_by' => $by->getKey(),
                'updated_at' => now(),
            ]);

        $this->refresh();

        if ($changed > 0) {
            $this->record('confirmed', $by);
        }

        return $changed > 0;
    }

    /** A customer may ask to cancel a pending or confirmed booking until the day before check-in. */
    public function canRequestCancellation(): bool
    {
        if (! in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true)) {
            return false;
        }

        $lastDay = BusinessDate::parse($this->check_in)->subDays((int) config('booking.cancellation_request_days_before'));

        return BusinessDate::today()->lte($lastDay);
    }

    public function canCancelPendingDirectly(): bool
    {
        return $this->status === self::STATUS_PENDING && $this->canRequestCancellation()
            && ! $this->paid_at && ! $this->paymongo_link_id && ! $this->paymongo_checkout_id;
    }

    public function cancelPendingByCustomer(string $reason): bool
    {
        if (! $this->canCancelPendingDirectly()) {
            return false;
        }

        $changed = static::query()->whereKey($this->getKey())->where('status', self::STATUS_PENDING)
            ->whereNull('paid_at')->whereNull('paymongo_link_id')->whereNull('paymongo_checkout_id')
            ->update([
                'status' => self::STATUS_CANCELLED,
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
                'updated_at' => now(),
            ]);

        $this->refresh();
        if ($changed) {
            $this->record('customer_cancelled', null, $reason);
        }

        return $changed > 0;
    }

    /** The customer asks to cancel. The seats stay held until the Director decides. */
    public function requestCancellation(string $reason): bool
    {
        if (! $this->canRequestCancellation()) {
            return false;
        }

        $changed = static::query()
            ->whereKey($this->getKey())
            ->whereIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMED])
            ->update([
                'status_before_request' => $this->status,
                'status' => self::STATUS_CANCELLATION_REQUESTED,
                'cancellation_requested_at' => now(),
                'cancellation_reason' => $reason,
                'updated_at' => now(),
            ]);

        $this->refresh();

        if ($changed > 0) {
            $this->record('cancellation_requested', null, $reason);
        }

        return $changed > 0;
    }

    /** The Director agrees: the booking is cancelled and its seats are free again. */
    public function approveCancellation(User $by, ?string $note = null): bool
    {
        $changed = static::query()
            ->whereKey($this->getKey())
            ->where('status', self::STATUS_CANCELLATION_REQUESTED)
            ->update([
                'status' => self::STATUS_CANCELLED,
                'cancellation_decision' => 'approved',
                'cancellation_decided_at' => now(),
                'decided_by' => $by->getKey(),
                'decision_note' => $note,
                'cancelled_at' => now(),
                'updated_at' => now(),
            ]);

        $this->refresh();

        if ($changed > 0) {
            $this->record('cancellation_approved', $by, $note);
        }

        return $changed > 0;
    }

    /** The Director refuses: the booking goes back to the status it had before the request. */
    public function rejectCancellation(User $by, ?string $note = null): bool
    {
        $changed = static::query()
            ->whereKey($this->getKey())
            ->where('status', self::STATUS_CANCELLATION_REQUESTED)
            ->update([
                'status' => $this->status_before_request ?? self::STATUS_CONFIRMED,
                'cancellation_decision' => 'rejected',
                'cancellation_decided_at' => now(),
                'decided_by' => $by->getKey(),
                'decision_note' => $note,
                'updated_at' => now(),
            ]);

        $this->refresh();

        if ($changed > 0) {
            $this->record('cancellation_declined', $by, $note);
        }

        return $changed > 0;
    }

    /**
     * The Director cancels a booking on their own (not as the answer to a request): a pending, confirmed or
     * cancellation-requested booking. The seats are free again at once.
     */
    public function cancelByDirector(User $by, ?string $note = null): bool
    {
        $changed = static::query()
            ->whereKey($this->getKey())
            ->whereIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_CANCELLATION_REQUESTED])
            ->update([
                'status' => self::STATUS_CANCELLED,
                'cancellation_decision' => 'director',
                'cancellation_decided_at' => now(),
                'decided_by' => $by->getKey(),
                'decision_note' => $note,
                'cancelled_at' => now(),
                'updated_at' => now(),
            ]);

        $this->refresh();

        if ($changed > 0) {
            $this->record('cancelled', $by, $note);
        }

        return $changed > 0;
    }

    /**
     * Moves a pending or confirmed package booking to another open departure of the same itinerary that has
     * room for all its travellers. Returns null when it worked, or a sentence saying why it could not.
     */
    public function moveToDeparture(Departure $target, User $by, ?string $note = null): ?string
    {
        return DB::transaction(function () use ($target, $by, $note): ?string {
            $target = Departure::query()->lockForUpdate()->with('itinerary')->find($target->getKey());
            $booking = static::query()->lockForUpdate()->find($this->getKey());

            if ($booking === null || ! in_array($booking->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true)) {
                return 'Only a pending or confirmed booking can be moved.';
            }

            if ($booking->departure_id === null) {
                return 'A custom route has no departure to move.';
            }

            if ($target === null || (int) $target->itinerary_id !== (int) $booking->itinerary_id) {
                return 'Choose a departure of the same itinerary.';
            }

            if ((int) $target->getKey() === (int) $booking->departure_id) {
                return 'The booking is already on that departure.';
            }

            if ($target->status !== Departure::STATUS_OPEN) {
                return 'That departure is not open.';
            }

            if ($target->departs_on < BusinessDate::today()->toDateString()) {
                return 'That departure has already started.';
            }

            if ($target->seatsLeft() < $booking->travelers) {
                return 'That departure has only '.$target->seatsLeft().' '.($target->seatsLeft() === 1 ? 'seat' : 'seats').' left.';
            }

            $from = $booking->check_in;

            $booking->forceFill([
                'departure_id' => $target->getKey(),
                'check_in' => $target->departs_on,
                'check_out' => $target->endsOn(),
            ])->save();

            $booking->record('rescheduled', $by, trim('From '.$from.' to '.$target->departs_on.($note ? '. '.$note : '')));
            $this->refresh();

            return null;
        });
    }

    /** The signed link in the confirmation email. It stops working when the booking's hold expires. */
    public function confirmationUrl(): string
    {
        return URL::temporarySignedRoute('booking.confirm', $this->confirmation_expires_at, ['booking' => $this->reference]);
    }

    /** Booking addresses use the reference (TTS-XXXXXX) instead of the row number. */
    public function getRouteKeyName(): string
    {
        return 'reference_no';
    }
}
