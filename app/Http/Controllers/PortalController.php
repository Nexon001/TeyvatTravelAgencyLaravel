<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Departure;
use App\Models\Invoice;
use App\Models\Itinerary;
use App\Services\BookingInvoices;
use App\Services\NationCatalog;
use App\Support\BusinessDate;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The customer portal: dashboard, invoices, passenger records and the package list. */
class PortalController extends Controller
{
    public function dashboard(Request $request, BookingInvoices $billing): View
    {
        $bookings = $request->user()->bookings()
            ->where('status', '!=', Booking::STATUS_UNVERIFIED)
            ->withCount('passengers')
            ->orderBy('check_in')
            ->get();

        // Also gives bookings made before invoicing existed their invoice.
        $invoices = $bookings->map(fn (Booking $booking) => $billing->sync($booking)?->setRelation('booking', $booking))
            ->filter()->sortByDesc('id')->values();

        $today = BusinessDate::today()->toDateString();
        $upcoming = $bookings->filter(fn (Booking $b) => $b->status !== Booking::STATUS_CANCELLED && $b->check_out >= $today)->values();
        $due = $invoices->filter(fn (Invoice $i) => $i->status === 'unpaid' && $i->booking->status === Booking::STATUS_CONFIRMED)
            ->sortBy('due_date')->values();

        return view('portal.dashboard', [
            ...$this->formatters(),
            'upcoming' => $upcoming,
            'next' => $upcoming->first(),
            'invoices' => $invoices,
            'due' => $due,
            'paidTotal' => $invoices->where('status', 'paid')->sum('total_amount'),
            'events' => BookingEvent::query()->with('booking')
                ->whereIn('booking_id', $bookings->modelKeys())
                ->latest('id')->limit(10)->get(),
        ]);
    }

    public function invoice(Request $request, Booking $booking, BookingInvoices $billing): View
    {
        $this->ensureOwn($request, $booking);
        $invoice = $billing->sync($booking);
        abort_unless($invoice !== null, 404);

        return view('portal.invoice', [
            ...$this->formatters(), 'booking' => $booking, 'invoice' => $invoice->load('items')]);
    }

    public function passengers(Request $request, Booking $booking): View
    {
        $this->ensureOwn($request, $booking);

        return view('portal.passengers', [
            ...$this->formatters(),
            'booking' => $booking,
            'passengers' => $booking->passengers()->orderBy('id')->get(),
            'editable' => $this->passengersEditable($booking),
        ]);
    }

    public function updatePassengers(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureOwn($request, $booking);
        abort_unless($this->passengersEditable($booking), 403);

        $data = $request->validate([
            'passengers' => ['required', 'array', 'max:'.$booking->travelers],
            'passengers.*.first_name' => ['nullable', 'string', 'max:100', 'required_with:passengers.*.last_name,passengers.*.email,passengers.*.phone'],
            'passengers.*.last_name' => ['nullable', 'string', 'max:100'],
            'passengers.*.email' => ['nullable', 'email', 'max:100'],
            'passengers.*.phone' => ['nullable', 'string', 'max:40'],
        ], ['passengers.*.first_name.required_with' => 'Add a first name for this traveller.']);

        DB::transaction(function () use ($booking, $data): void {
            $booking->passengers()->delete();
            foreach ($data['passengers'] as $row) {
                if (filled($row['first_name'] ?? null)) {
                    $booking->passengers()->create($row);
                }
            }
        });

        return redirect()->route('portal.passengers', $booking)->with('portal_status', 'Passenger records saved.');
    }

    public function packages(Request $request, NationCatalog $catalog): View
    {
        $filters = $request->validate([
            'nation' => ['nullable', 'string', 'max:40'],
            'max_price' => ['nullable', 'integer', 'min:1'],
            'max_days' => ['nullable', 'integer', 'min:1'],
            'travelers' => ['nullable', 'integer', 'min:1', 'max:'.config('booking.max_travelers_per_booking')],
        ]);
        $seats = (int) ($filters['travelers'] ?? 1);

        $packages = Itinerary::query()->active()->ordered()
            ->when($filters['nation'] ?? null, fn ($q, $slug) => $q->whereHas('nationRecord', fn ($n) => $n->where('slug', $slug)))
            ->when($filters['max_price'] ?? null, fn ($q, $price) => $q->where('price_per_person', '<=', $price))
            ->when($filters['max_days'] ?? null, fn ($q, $days) => $q->where('days', '<=', $days))
            ->with(['departures' => fn ($q) => $q->upcoming()->withSeatsTaken()->orderBy('departure_date')])
            ->get()
            ->each(fn (Itinerary $i) => $i->setRelation('departures', $i->departures
                ->filter(fn (Departure $d) => $d->isBookable() && $d->seatsLeft() >= $seats)->values()));

        // Asking for a number of seats hides packages that have no date with that many.
        if (isset($filters['travelers'])) {
            $packages = $packages->filter(fn (Itinerary $i) => $i->departures->isNotEmpty());
        }

        return view('portal.packages', [
            ...$this->formatters(),
            'packages' => $packages,
            'filters' => $filters,
            'nations' => collect($catalog->slugs())->mapWithKeys(fn ($slug) => [$slug => $catalog->name($slug)]),
        ]);
    }

    /** @return array<string, \Closure> how the portal pages write dates and money */
    private function formatters(): array
    {
        return [
            'date' => fn ($value) => Carbon::parse($value)->format('M j, Y'),
            'peso' => fn ($value) => '₱'.number_format((float) $value),
        ];
    }

    /** 404 rather than 403, so another customer's reference is not revealed. */
    private function ensureOwn(Request $request, Booking $booking): void
    {
        abort_unless($booking->user_id !== null && (int) $booking->user_id === (int) $request->user()->id
            && $booking->status !== Booking::STATUS_UNVERIFIED, 404);
    }

    /** Names can change until the day before check-in, on a booking that is still going ahead. */
    private function passengersEditable(Booking $booking): bool
    {
        return in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED], true)
            && $booking->check_in > BusinessDate::today()->toDateString();
    }
}
