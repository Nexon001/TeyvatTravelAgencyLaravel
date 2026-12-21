<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Mail\BookingConfirmationMail;
use App\Models\Booking;
use App\Models\Departure;
use App\Models\Itinerary;
use App\Services\NationCatalog;
use App\Support\BusinessDate;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class BookingController extends Controller
{
    public function __construct(private NationCatalog $catalog) {}

    public function create(Request $request): View
    {
        return view('Booking', [
            'nations' => $this->catalog->all(),
            'preselect' => $this->preselect($request),
            'config' => [
                'earliest' => BusinessDate::today()->addDays((int) config('booking.lead_days'))->toDateString(),
                'latest' => BusinessDate::today()->addMonths((int) config('booking.horizon_months'))->toDateString(),
                'minDays' => (int) config('booking.min_days'),
                'maxCustomDays' => (int) config('booking.max_custom_days'),
                'maxTravelers' => (int) config('booking.max_travelers_per_booking'),
                'departuresUrl' => url('/book/departures'),
                'csrfUrl' => route('booking.csrf'),
                'deskEmail' => config('agency.desk_email'),
            ],
        ]);
    }

    /**
     * Pre-fill the destination from the link the traveller came from:
     * /book?itinerary=liyue-1 (a "Book Now" button on an itinerary) or /book?nation=liyue.
     *
     * @return array{nation: ?string, itinerary: ?string}
     */
    private function preselect(Request $request): array
    {
        $itinerary = $this->catalog->itinerary((string) $request->query('itinerary', ''));

        if ($itinerary !== null) {
            return ['nation' => $itinerary['nation'], 'itinerary' => $itinerary['id']];
        }

        $nation = (string) $request->query('nation', '');

        return [
            'nation' => in_array($nation, $this->catalog->slugs(), true) ? $nation : null,
            'itinerary' => null,
        ];
    }

    /** A fresh CSRF token, so a tab left open past the session lifetime can retry without losing the form. */
    public function csrf(): JsonResponse
    {
        return response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store');
    }

    /**
     * The dates an itinerary can still be booked on, with the seats left on each.
     * Departures past their booking cutoff are not listed; full ones are, so travellers can see they exist.
     */
    public function departures(Itinerary $itinerary): JsonResponse
    {
        abort_unless($itinerary->is_active, 404);

        $low = (int) config('booking.low_seats_threshold');

        $departures = $itinerary->departures()
            ->upcoming()
            ->withSeatsTaken()
            ->orderBy('departure_date')
            ->get()
            ->each(fn (Departure $departure) => $departure->setRelation('itinerary', $itinerary))
            ->filter(fn (Departure $departure) => $departure->isBookable())
            ->take(24)
            ->map(function (Departure $departure) use ($low) {
                $left = $departure->seatsLeft();

                return [
                    'id' => $departure->id,
                    'departs_on' => $departure->departs_on,
                    'ends_on' => $departure->endsOn(),
                    'closes_on' => $departure->closesOn(),
                    'seats' => $departure->seats,
                    'seats_left' => $left,
                    'availability' => $left === 0 ? 'full' : ($left <= $low ? 'low' : 'open'),
                    'min_travelers' => $departure->min_travelers,
                    'guaranteed' => $departure->isGuaranteed(),
                    'travelers_needed' => $departure->travelersNeeded(),
                ];
            })
            ->values();

        return response()->json([
            'itinerary' => [
                'id' => $itinerary->slug,
                'title' => $itinerary->title,
                'days' => $itinerary->days,
                'price' => $itinerary->price,
            ],
            'departures' => $departures,
        ])->header('Cache-Control', 'no-store');
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        // A real traveller books once or twice. Stops one connection from holding many seats with made-up emails.
        $ipKey = 'booking-day|'.$request->ip();

        if (RateLimiter::tooManyAttempts($ipKey, (int) config('booking.max_per_ip_per_day'))) {
            return response()->json([
                'message' => 'Too many bookings were made from this connection today. Please email our desk to book more.',
                'limit' => 'daily',
            ], 429);
        }

        $data = $request->validated();
        $isCustom = $data['itinerary'] === 'custom';
        $itinerary = $isCustom ? null : Itinerary::query()->active()->where('slug', $data['itinerary'])->first();
        $travelers = (int) $data['travelers'];

        // One booking at a time per departure, so two travellers cannot both take the last seat.
        $lockKey = $isCustom ? 'bookings:custom' : 'bookings:departure:'.$data['departure_id'];

        try {
            $booking = Cache::lock($lockKey, 10)->block(5, function () use ($data, $isCustom, $itinerary, $travelers, $request) {
                return DB::transaction(function () use ($data, $isCustom, $itinerary, $travelers, $request) {
                    $departure = null;

                    if (! $isCustom) {
                        $departure = Departure::query()->whereKey($data['departure_id'])->lockForUpdate()->first();
                        $this->ensureSeatsAvailable($departure, $itinerary, $travelers);
                    }

                    $this->ensureNotDuplicate($data, $departure);
                    $this->ensureUnderLimit($data['email']);

                    $checkIn = $isCustom ? $data['check_in'] : $departure->departs_on;
                    $days = $isCustom ? (int) $data['days'] : $itinerary->days;

                    $created = Booking::create([
                        'reference' => $this->newReference(),
                        'user_id' => $this->ownerId($request, $data['email']),
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'phone' => $data['phone'],
                        'nation' => $data['nation'],
                        'itinerary' => $itinerary?->slug,
                        'itinerary_id' => $itinerary?->id,
                        'itinerary_title' => $itinerary?->title,
                        'departure_id' => $departure?->id,
                        'check_in' => $checkIn,
                        'check_out' => BusinessDate::parse($checkIn)->addDays($days - 1)->toDateString(),
                        'days' => $days,
                        'travelers' => $travelers,
                        // Copies, so changing the itinerary's price later never changes a booking already made.
                        'unit_price' => $itinerary?->price,
                        'total_price' => $itinerary ? $itinerary->price * $travelers : null,
                        'is_custom' => $isCustom,
                        // Holds the seats until the traveller opens the emailed link (see Booking::confirmByEmail()).
                        'status' => Booking::STATUS_UNVERIFIED,
                        'confirmation_expires_at' => now()->addHours((int) config('booking.confirm_within_hours')),
                    ]);

                    $created->record('booked');

                    return $created;
                });
            });
        } catch (LockTimeoutException) {
            return response()->json(['message' => 'The booking desk is busy. Please try again in a moment.'], 503);
        }

        try {
            Mail::to($booking->email)->send(new BookingConfirmationMail($booking, $booking->confirmationUrl()));
        } catch (Throwable $e) {
            report($e);

            // The traveller never got the link, so the held seats are released instead of sitting there until they expire.
            $booking->delete();

            return response()->json([
                'message' => 'We could not send the confirmation email, so nothing was booked. Please check the address and try again in a few minutes, or email our desk.',
            ], 503);
        }

        RateLimiter::hit($ipKey, 86400);

        return response()->json([
            'reference' => $booking->reference,
            'status' => $booking->status,
            'confirm_within_hours' => (int) config('booking.confirm_within_hours'),
            'name' => $booking->name,
            'email' => $booking->email,
            'nation' => $this->catalog->name($booking->nation),
            'itinerary_title' => $booking->itinerary_title ?? 'Custom route',
            'is_custom' => $booking->is_custom,
            'check_in' => $booking->check_in,
            'check_out' => $booking->check_out,
            'days' => $booking->days,
            'nights' => $booking->nights,
            'travelers' => $booking->travelers,
            'unit_price' => $booking->unit_price,
            'total_price' => $booking->total_price,
        ], 201);
    }

    /**
     * The departure must belong to the itinerary, still be open, and have seats for everyone in the booking.
     *
     * @throws ValidationException
     */
    private function ensureSeatsAvailable(?Departure $departure, Itinerary $itinerary, int $travelers): void
    {
        if ($departure === null || $departure->itinerary_id !== $itinerary->id) {
            throw ValidationException::withMessages(['departure_id' => 'That departure is no longer available. Please choose another date.']);
        }

        if (! $departure->isBookable()) {
            throw ValidationException::withMessages(['departure_id' => 'Bookings for that departure are closed. Please choose another date.']);
        }

        $left = $departure->seatsLeft();

        if ($left < $travelers) {
            throw ValidationException::withMessages([
                'travelers' => $left === 0
                    ? 'That departure is full. Please choose another date.'
                    : 'Only '.$left.' '.Str::plural('seat', $left).' left on that departure.',
            ]);
        }
    }

    /**
     * The same email cannot book the same departure (or the same custom start date) twice.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function ensureNotDuplicate(array $data, ?Departure $departure): void
    {
        $query = Booking::query()->active()->where('contact_email', $data['email']);

        if ($departure !== null) {
            $query->where('schedule_id', $departure->id);
        } else {
            $query->where('is_custom', true)->where('check_in', $data['check_in']);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages(['email' => 'This email address already has a booking for that date.']);
        }
    }

    /** @throws ValidationException */
    private function ensureUnderLimit(string $email): void
    {
        $upcoming = Booking::query()
            ->active()
            ->where('contact_email', $email)
            ->where('check_out', '>=', BusinessDate::today()->toDateString())
            ->count();

        if ($upcoming >= (int) config('booking.max_upcoming_per_email')) {
            throw ValidationException::withMessages([
                'email' => 'This email address already has '.$upcoming.' upcoming bookings. Please contact our desk for more.',
            ]);
        }
    }

    /** The booking belongs to the logged-in account only when that account's verified email is the one entered. */
    private function ownerId(Request $request, string $email): ?int
    {
        $user = $request->user();

        return $user !== null && $user->hasVerifiedEmail() && Str::lower($user->email) === $email ? $user->id : null;
    }

    /** A short reference like TTS-4K9PQ2 that is not already taken. */
    private function newReference(): string
    {
        do {
            $reference = 'TTS-'.Str::upper(Str::random(6));
        } while (Booking::query()->where('reference_no', $reference)->exists());

        return $reference;
    }
}
