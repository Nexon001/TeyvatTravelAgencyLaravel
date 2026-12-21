<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InboxFilterRequest;
use App\Models\Booking;
use App\Models\Departure;
use App\Models\Inquiry;
use App\Models\Itinerary;
use App\Models\User;
use App\Services\BookingReport;
use App\Services\DashboardStats;
use App\Services\NationCatalog;
use App\Support\BusinessDate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const INBOX_PAGE_SIZE = 10;

    public function index(InboxFilterRequest $request, DashboardStats $stats, NationCatalog $catalog, BookingReport $report): View
    {
        $filters = $request->filters();

        // Unanswered = pending or in progress. "Overdue" counts business days, so it is worked out once here
        // and the page reuses the list instead of recalculating it for every message.
        $open = Inquiry::query()->open()->get(['id', 'status', 'created_at']);
        $overdueIds = $open->filter(fn (Inquiry $inquiry) => $inquiry->isOverdue())->pluck('id')->all();

        $query = Inquiry::query()->with('replies.user');

        if ($filters['q'] !== '') {
            // "!" is the LIKE escape character, so a "%" or "_" typed in the search box is searched for literally.
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';

            $query->where(function ($where) use ($term) {
                foreach (['name', 'email', 'message'] as $i => $column) {
                    $where->{$i === 0 ? 'whereRaw' : 'orWhereRaw'}($column." LIKE ? ESCAPE '!'", [$term]);
                }
            });
        }

        match ($filters['status']) {
            'open' => $query->open(),
            'overdue' => $query->whereIn('id', $overdueIds),
            Inquiry::STATUS_PENDING, Inquiry::STATUS_IN_PROGRESS, Inquiry::STATUS_RESOLVED => $query->where('status', $filters['status']),
            default => null,
        };

        if ($filters['subject'] !== '') {
            $query->where('subject', $filters['subject']);
        }

        $bookingFilters = $request->bookingFilters();
        $departureFilters = $request->departureFilters();
        $today = BusinessDate::today()->toDateString();

        // ---- Bookings: the ones waiting for the Director come first ----
        $paymentFilter = $request->paymentFilter();
        $bookingQuery = $report->query($bookingFilters, $paymentFilter);

        $bookings = $bookingQuery
            ->orderByRaw("case when status in ('pending', 'cancellation_requested') then 0 else 1 end")
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'bookings_page')
            ->withQueryString();

        // Registered accounts and their booking counts. Guest bookings remain in Bookings.
        $customerSearch = $request->query('csearch', '');
        $customerSearch = is_string($customerSearch) ? mb_substr(trim($customerSearch), 0, 100) : '';
        $customerRole = $request->query('crole', '');
        $customerRole = in_array($customerRole, [User::ROLE_CUSTOMER, User::ROLE_ADMIN], true) ? $customerRole : '';
        $customers = User::query()
            ->select(['id', 'name', 'email', 'role', 'created_at'])
            ->withCount(['bookings' => fn ($q) => $q->where('status', '!=', Booking::STATUS_UNVERIFIED)])
            ->when($customerSearch !== '', fn ($q) => $q->where(function ($q) use ($customerSearch) {
                $q->where('name', 'like', '%'.$customerSearch.'%')->orWhere('email', 'like', '%'.$customerSearch.'%');
            }))
            ->when($customerRole !== '', fn ($q) => $q->where('role', $customerRole))
            ->orderByDesc('id')->paginate(15, ['*'], 'customers_page')->withQueryString();

        // ---- Departures: what is coming up, and which ones are short of travellers ----
        $upcomingDepartures = Departure::query()->with('itinerary')->withSeatsTaken()
            ->where('departure_date', '>=', $today)->orderBy('departure_date')->get();

        $departuresQuery = Departure::query()->with('itinerary')->withSeatsTaken();

        if ($departureFilters['ditinerary'] !== '') {
            $departuresQuery->whereHas('itinerary', fn ($q) => $q->where('slug', $departureFilters['ditinerary']));
        }

        $departures = match ($departureFilters['dfilter']) {
            'past' => $departuresQuery->where('departure_date', '<', $today)->orderByDesc('departure_date')->limit(60)->get(),
            'cancelled' => $departuresQuery->where('schedule_status', Departure::STATUS_CANCELLED)->orderByDesc('departure_date')->limit(60)->get(),
            'closed' => $departuresQuery->where('schedule_status', Departure::STATUS_CLOSED)->where('departure_date', '>=', $today)->orderBy('departure_date')->limit(60)->get(),
            'attention' => $departuresQuery->where('departure_date', '>=', $today)->orderBy('departure_date')->get()->filter(fn (Departure $d) => $d->needsDecision())->values(),
            default => $departuresQuery->whereIn('schedule_status', [Departure::STATUS_OPEN, Departure::STATUS_CLOSED])->where('departure_date', '>=', $today)->orderBy('departure_date')->limit(100)->get(),
        };

        // ---- Itineraries, in the order of the nations ----
        $nationOrder = array_flip($catalog->slugs());
        $itineraries = Itinerary::query()
            ->withCount('bookings')
            ->withCount(['departures as upcoming_departures' => fn ($q) => $q->where('schedule_status', Departure::STATUS_OPEN)->where('departure_date', '>=', $today)])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->sortBy(fn (Itinerary $itinerary) => $nationOrder[$itinerary->nation] ?? 99)
            ->values();

        return view('admin.dashboard', [
            'activeTab' => $request->activeTab(),
            'bookings' => $bookings,
            'customers' => $customers,
            'customerSearch' => $customerSearch,
            'customerRole' => $customerRole,
            'payments' => Booking::query()->with('demoPayment')->where(function ($query) {
                $query->whereNotNull('paymongo_link_id')->orWhereNotNull('paymongo_checkout_id')->orWhereNotNull('paid_at')
                    ->orWhereHas('demoPayment');
            })
                ->orderByRaw('case when paid_at is null then 0 else 1 end')
                ->orderByDesc('id')->paginate(15, ['*'], 'payments_page')->withQueryString(),
            'bookingFilters' => $bookingFilters,
            'paymentFilter' => $paymentFilter,
            'bookingsNeedingDecision' => Booking::query()->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_CANCELLATION_REQUESTED])->count(),
            'departures' => $departures,
            'departureFilters' => $departureFilters,
            'departuresNeedingDecision' => $upcomingDepartures->filter(fn (Departure $d) => $d->needsDecision())->count(),
            'itineraries' => $itineraries,
            'itineraryOptions' => Itinerary::query()->with('nationRecord')->active()->orderBy('nation_id')->orderBy('sort_order')->get(['id', 'slug', 'itinerary_name', 'nation_id', 'days', 'seats', 'min_travelers']),
            'nationNames' => collect($catalog->slugs())->mapWithKeys(fn (string $slug) => [$slug => $catalog->name($slug)])->all(),
            'inquiries' => $query->latest()->latest('id')->paginate(self::INBOX_PAGE_SIZE)->withQueryString(),
            'inquiryTotal' => Inquiry::query()->count(),
            'openCount' => $open->count(),
            'overdueCount' => count($overdueIds),
            'overdueIds' => $overdueIds,
            'subjects' => Inquiry::query()->whereNotNull('subject')->distinct()->orderBy('subject')->pluck('subject'),
            'filters' => $filters,
            'summary' => $stats->summary(),
            'paymentTotals' => $stats->paymentTotals(),
            'monthly' => $stats->monthlyBookings(),
            'monthlyRevenue' => $stats->monthlyRevenue(),
            'topItineraries' => $stats->topItineraries(),
        ]);
    }
}
