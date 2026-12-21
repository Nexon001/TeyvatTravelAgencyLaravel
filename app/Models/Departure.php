<?php

namespace App\Models;

use App\Models\Concerns\MapsLegacyAttributes;
use App\Support\BusinessDate;
use Database\Factories\DepartureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * One scheduled run of an itinerary. Dates are plain Y-m-d strings (agency calendar days, no time of day).
 */
#[Fillable(['itinerary_id', 'departs_on', 'seats', 'min_travelers', 'cutoff_days', 'status',
    'departure_date', 'return_date', 'total_slots', 'schedule_status'])]
class Departure extends Model
{
    /** @use HasFactory<DepartureFactory> */
    use HasFactory, MapsLegacyAttributes;

    protected $table = 'itinerary_schedules';

    protected array $legacyColumns = [
        'departs_on' => 'departure_date',
        'seats' => 'total_slots',
        'status' => 'schedule_status',
    ];

    protected static function booted(): void
    {
        static::saving(function (Departure $departure): void {
            $days = (int) Itinerary::query()->whereKey($departure->itinerary_id)->value('days');
            if ($departure->departure_date && $days > 0) {
                $departure->return_date = BusinessDate::parse($departure->departure_date)->addDays($days - 1)->toDateString();
            }
        });
    }

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [self::STATUS_OPEN, self::STATUS_CLOSED, self::STATUS_CANCELLED];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_slots' => 'integer',
            'min_travelers' => 'integer',
            'cutoff_days' => 'integer',
        ];
    }

    /** @return BelongsTo<Itinerary, $this> */
    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'schedule_id');
    }

    /** Travellers on bookings that hold seats (see Booking::scopeActive). */
    public function seatsTaken(): int
    {
        // withSum() may already have loaded it for a whole list.
        if (array_key_exists('seats_taken', $this->attributes)) {
            return (int) $this->attributes['seats_taken'];
        }

        return (int) $this->bookings()->active()->sum('number_of_travellers');
    }

    public function seatsLeft(): int
    {
        return max(0, $this->seats - $this->seatsTaken());
    }

    /** The minimum group has been reached, so the departure will run. */
    public function isGuaranteed(): bool
    {
        return $this->seatsTaken() >= $this->min_travelers;
    }

    /** Travellers still needed before the departure is guaranteed to run. */
    public function travelersNeeded(): int
    {
        return max(0, $this->min_travelers - $this->seatsTaken());
    }

    /** Last day of the trip (the itinerary's length counts the first day). */
    public function endsOn(): string
    {
        return BusinessDate::parse($this->departs_on)->addDays(max(0, $this->itinerary->days - 1))->toDateString();
    }

    /** The last day on which this departure can still be booked. */
    public function closesOn(): string
    {
        return BusinessDate::parse($this->departs_on)->subDays($this->cutoff_days)->toDateString();
    }

    /** Open, and not yet past its booking cutoff. */
    public function isBookable(): bool
    {
        return $this->status === self::STATUS_OPEN
            && BusinessDate::today()->toDateString() <= $this->closesOn();
    }

    /** Open departures that start today or later (the cutoff is checked with isBookable()). */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('schedule_status', self::STATUS_OPEN)->where('departure_date', '>=', BusinessDate::today()->toDateString());
    }

    /** Past its booking cutoff and still short of the minimum group: the Director has to decide what happens to it. */
    public function needsDecision(): bool
    {
        return $this->status === self::STATUS_OPEN
            && BusinessDate::today()->toDateString() > $this->closesOn()
            && $this->departs_on >= BusinessDate::today()->toDateString()
            && ! $this->isGuaranteed();
    }

    /** The bookings that hold seats on this departure and are still alive (not cancelled, not expired). */
    public function activeBookings(): Collection
    {
        return $this->bookings()->active()->orderBy('id')->get();
    }

    /**
     * Cancels the departure and every booking on it, freeing all seats. Returns the bookings that were cancelled,
     * so the Director can tell those travellers. Bookings still waiting for their email link are cancelled too,
     * but are not returned (they never confirmed an address, so there is nobody to write to).
     *
     * @return Collection<int, Booking>
     */
    public function cancelWithBookings(User $by, ?string $note = null): Collection
    {
        return DB::transaction(function () use ($by, $note): Collection {
            $this->forceFill(['status' => self::STATUS_CANCELLED])->save();
            $told = new Collection;

            foreach ($this->activeBookings() as $booking) {
                if ($booking->status === Booking::STATUS_UNVERIFIED) {
                    $booking->forceFill(['status' => Booking::STATUS_CANCELLED, 'cancelled_at' => now(), 'confirmation_expires_at' => null])->save();

                    continue;
                }

                if ($booking->cancelByDirector($by, trim('The departure was cancelled. '.$note))) {
                    $told->push($booking);
                }
            }

            return $told;
        });
    }

    /**
     * Moves every booking on this departure to another open departure of the same itinerary, if all the travellers
     * fit. Returns the bookings moved, or a sentence saying why nothing was moved.
     *
     * @return Collection<int, Booking>|string
     */
    public function moveBookingsTo(Departure $target, User $by, ?string $note = null): Collection|string
    {
        return DB::transaction(function () use ($target, $by, $note): Collection|string {
            $target = static::query()->lockForUpdate()->with('itinerary')->find($target->getKey());
            $bookings = $this->activeBookings();

            if ($target === null || (int) $target->itinerary_id !== (int) $this->itinerary_id) {
                return 'Choose a departure of the same itinerary.';
            }

            if ((int) $target->getKey() === (int) $this->getKey()) {
                return 'That is the same departure.';
            }

            if ($target->status !== self::STATUS_OPEN || $target->departs_on < BusinessDate::today()->toDateString()) {
                return 'That departure is not open.';
            }

            if ($bookings->isEmpty()) {
                return 'There are no bookings to move.';
            }

            $travelers = (int) $bookings->sum('travelers');

            if ($target->seatsLeft() < $travelers) {
                return 'That departure has '.$target->seatsLeft().' seats left but '.$travelers.' travellers need places.';
            }

            $moved = new Collection;

            foreach ($bookings as $booking) {
                $from = $booking->check_in;

                $booking->forceFill([
                    'departure_id' => $target->getKey(),
                    'check_in' => $target->departs_on,
                    'check_out' => $target->endsOn(),
                ])->save();

                $booking->record('rescheduled', $by, trim('From '.$from.' to '.$target->departs_on.($note ? '. '.$note : '')));

                // Bookings still waiting for their email link move too, but there is nobody to write to yet.
                if ($booking->status !== Booking::STATUS_UNVERIFIED) {
                    $moved->push($booking);
                }
            }

            return $moved;
        });
    }

    /** Adds a seats_taken column to each departure in a list, in one query. */
    public function scopeWithSeatsTaken(Builder $query): void
    {
        $query->withSum(['bookings as seats_taken' => fn (Builder $bookings) => $bookings->active()], 'number_of_travellers');
    }
}
