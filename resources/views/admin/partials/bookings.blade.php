@php
    $when = fn (string $ymd) => \Carbon\Carbon::parse($ymd)->format('M j, Y');
    $bookingFiltersActive = count(array_filter($bookingFilters, fn ($value) => $value !== '')) > 0 || $paymentFilter !== '';
@endphp
<section class="admin-panel" id="admin-panel-bookings" role="tabpanel" aria-labelledby="admin-tab-bookings" data-admin-panel="bookings" hidden>
  <h2 class="admin-panel__heading">Bookings</h2>
  <p class="admin-panel__intro">Confirm new bookings and answer cancellation requests.</p>

  @if (session('admin_status'))
    <p class="admin-inbox__flash admin-inbox__flash--ok" role="status">{{ session('admin_status') }}</p>
  @endif
  @if (session('admin_error'))
    <p class="admin-inbox__flash admin-inbox__flash--err" role="alert">{{ session('admin_error') }}</p>
  @endif

  <div class="admin-card">
    <p class="admin-chart-card__caption">
      {{ $bookings->total() }} {{ $bookings->total() === 1 ? 'booking' : 'bookings' }} shown
      · {{ $bookingsNeedingDecision }} {{ $bookingsNeedingDecision === 1 ? 'needs' : 'need' }} your decision
    </p>

    <form class="admin-inbox__filters" method="GET" action="{{ route('admin.dashboard') }}" role="search">
      <input type="hidden" name="tab" value="bookings">
      <input type="search" name="bq" value="{{ $bookingFilters['bq'] }}" placeholder="Reference, name or email" aria-label="Search bookings" maxlength="100">
      <select name="bstatus" aria-label="Filter by status">
        <option value="">Active bookings</option>
        <option value="attention" @selected($bookingFilters['bstatus'] === 'attention')>Needs my decision</option>
        <option value="pending" @selected($bookingFilters['bstatus'] === 'pending')>Waiting for the Director</option>
        <option value="confirmed" @selected($bookingFilters['bstatus'] === 'confirmed')>Confirmed</option>
        <option value="cancellation_requested" @selected($bookingFilters['bstatus'] === 'cancellation_requested')>Cancellation requested</option>
        <option value="cancelled" @selected($bookingFilters['bstatus'] === 'cancelled')>Cancelled</option>
        <option value="unverified" @selected($bookingFilters['bstatus'] === 'unverified')>Waiting for email</option>
        <option value="all" @selected($bookingFilters['bstatus'] === 'all')>Everything</option>
      </select>
      <select name="pstatus" aria-label="Filter by payment status">
        <option value="">All payment statuses</option>
        <option value="paid" @selected($paymentFilter === 'paid')>Paid</option>
        <option value="unpaid" @selected($paymentFilter === 'unpaid')>Unpaid</option>
      </select>
      <select name="bnation" aria-label="Filter by nation">
        <option value="">All nations</option>
        @foreach ($nationNames as $slug => $name)
          <option value="{{ $slug }}" @selected($bookingFilters['bnation'] === $slug)>{{ $name }}</option>
        @endforeach
      </select>
      <select name="bitinerary" aria-label="Filter by itinerary">
        <option value="">All itineraries</option>
        @foreach ($itineraries as $itinerary)
          <option value="{{ $itinerary->slug }}" @selected($bookingFilters['bitinerary'] === $itinerary->slug)>{{ $itinerary->title }}</option>
        @endforeach
      </select>
      <label>Travel from <input type="date" name="bfrom" value="{{ $bookingFilters['bfrom'] }}"></label>
      <label>Travel to <input type="date" name="bto" value="{{ $bookingFilters['bto'] }}"></label>
      <button type="submit" class="admin-submit admin-submit--small">Filter</button>
      @if ($bookingFiltersActive)
        <a class="admin-inbox__clear" href="{{ route('admin.dashboard', ['tab' => 'bookings']) }}">Clear</a>
      @endif
    </form>
    <div class="admin-form-actions">
      <a class="admin-submit" href="{{ route('admin.bookings.export', [...$bookingFilters, 'pstatus' => $paymentFilter]) }}">Export matching bookings as CSV</a>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Reference</th><th>Traveller</th><th>Trip</th><th>Dates</th><th>People</th><th>Total</th><th>Status</th><th>Payment</th></tr></thead>
        <tbody>
          @forelse ($bookings as $booking)
            <tr>
              <td><a href="{{ route('admin.bookings.show', $booking) }}">{{ $booking->reference }}</a></td>
              <td>{{ $booking->name }}<br><small>{{ $booking->email }}</small></td>
              <td>{{ $booking->itinerary_title ?? 'Custom route' }}<br><small>{{ $nationNames[$booking->nation] ?? '' }}</small></td>
              <td>{{ $when($booking->check_in) }}<br><small>to {{ $when($booking->check_out) }}</small></td>
              <td>{{ $booking->travelers }}</td>
              <td>{{ $booking->total_price !== null ? '₱'.number_format($booking->total_price) : 'Quote' }}</td>
              <td><span class="status-badge status-badge--{{ $booking->status }}">{{ $booking->statusLabel() }}</span></td>
              <td>{{ $booking->paid_at ? 'Paid ('.$booking->payment_mode.')' : (($booking->paymongo_link_id || $booking->paymongo_checkout_id) ? 'Awaiting payment' : 'No checkout') }}</td>
            </tr>
          @empty
            <tr><td class="admin-empty" colspan="8">{{ $bookingFiltersActive ? 'No booking matches these filters.' : 'No bookings yet.' }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($bookings->hasPages())
      <nav class="admin-pager" aria-label="Bookings pages">
        @if ($bookings->onFirstPage()) <span>Previous</span> @else <a href="{{ $bookings->previousPageUrl() }}">Previous</a> @endif
        <span>Page {{ $bookings->currentPage() }} of {{ $bookings->lastPage() }}</span>
        @if ($bookings->hasMorePages()) <a href="{{ $bookings->nextPageUrl() }}">Next</a> @else <span>Next</span> @endif
      </nav>
    @endif
  </div>
</section>
