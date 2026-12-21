<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Services\NationCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const PAGE_SIZE = 10;

    /** The tabs of the list, each with the label shown to the traveller. */
    public const FILTERS = [
        'upcoming' => 'Upcoming',
        'past' => 'Past',
        'cancelled' => 'Cancelled',
        'all' => 'All',
    ];

    public function __construct(private NationCatalog $catalog) {}

    /** FR-23: the traveller's own bookings and where each one stands. */
    public function index(Request $request): View
    {
        $customer = $request->user()->ensureCustomer();
        $filter = array_key_exists((string) $request->query('show'), self::FILTERS) ? (string) $request->query('show') : 'upcoming';

        $query = $customer->bookings();

        match ($filter) {
            'upcoming' => $query->upcoming()->orderBy('check_in'),
            'past' => $query->finished()->latest('check_in'),
            'cancelled' => $query->where('status', 'cancelled')->latest('check_in'),
            default => $query->latest('check_in'),
        };

        return view('account.bookings.index', [
            'bookings' => $query->paginate(self::PAGE_SIZE)->withQueryString(),
            'filter' => $filter,
            'filters' => self::FILTERS,
            'catalog' => $this->catalog,
        ]);
    }

    public function show(Request $request, string $reference): View
    {
        $booking = $this->ownBooking($request, $reference);

        return view('account.bookings.show', [
            'booking' => $booking->load('events'),
            'catalog' => $this->catalog,
        ]);
    }

    /** FR-24: cancel a booking the desk has not confirmed yet. The slot is free again because cancelled bookings do not count. */
    public function cancel(Request $request, string $reference): RedirectResponse
    {
        $booking = $this->ownBooking($request, $reference);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:300'],
        ]);

        if (! $booking->isCancellableByCustomer()) {
            return redirect()->route('account.bookings.show', $booking->reference)
                ->with('account_error', 'This booking can no longer be cancelled online. Please contact our desk.');
        }

        $cancelled = DB::transaction(function () use ($booking, $data, $request) {
            // The status is part of the WHERE clause, so a double click cannot cancel (and log) twice.
            $changed = Booking::query()
                ->whereKey($booking->id)
                ->whereIn('status', (array) config('booking.customer_cancel_statuses'))
                ->update(['status' => 'cancelled', 'updated_at' => now()]);

            if ($changed === 1) {
                $booking->events()->create([
                    'user_id' => $request->user()->id,
                    'type' => 'cancelled',
                    'note' => filled($data['reason'] ?? null) ? trim($data['reason']) : 'Cancelled by the traveller.',
                ]);
            }

            return $changed === 1;
        });

        return redirect()->route('account.bookings.show', $booking->reference)->with(
            $cancelled ? 'account_status' : 'account_error',
            $cancelled ? 'Booking '.$booking->reference.' is cancelled.' : 'This booking can no longer be cancelled online. Please contact our desk.',
        );
    }

    /** Only the logged-in customer's own bookings are looked up, so another traveller's reference gives a 404. */
    private function ownBooking(Request $request, string $reference): Booking
    {
        /** @var Customer $customer */
        $customer = $request->user()->ensureCustomer();

        return $customer->bookings()->where('reference', $reference)->firstOrFail();
    }
}
