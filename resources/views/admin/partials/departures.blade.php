@php
    $when = fn (string $ymd) => \Carbon\Carbon::parse($ymd)->format('M j, Y');
    $departureFiltersActive = $departureFilters['dfilter'] !== 'upcoming' || $departureFilters['ditinerary'] !== '';
@endphp
<section class="admin-panel" id="admin-panel-departures" role="tabpanel" aria-labelledby="admin-tab-departures" data-admin-panel="departures" hidden>
  <h2 class="admin-panel__heading">Departures</h2>
  <p class="admin-panel__intro">Schedule departures and watch how many travellers each one has. A departure runs once its minimum group has booked.</p>

  @if (session('admin_status'))
    <p class="admin-inbox__flash admin-inbox__flash--ok" role="status">{{ session('admin_status') }}</p>
  @endif
  @if (session('admin_error'))
    <p class="admin-inbox__flash admin-inbox__flash--err" role="alert">{{ session('admin_error') }}</p>
  @endif

  <details class="admin-card admin-add" @if (old('departure_form') !== null) open @endif>
    <summary>Schedule a departure</summary>
    <form class="admin-form-grid" method="POST" action="{{ route('admin.departures.store') }}">
      @csrf
      <input type="hidden" name="departure_form" value="1">
      <label class="admin-field admin-field--wide" for="dep-itinerary">Itinerary
        <select id="dep-itinerary" name="itinerary_id" required>
          <option value="">Choose an itinerary</option>
          @foreach ($itineraryOptions as $option)
            <option value="{{ $option->id }}" @selected((string) old('itinerary_id') === (string) $option->id)>{{ $nationNames[$option->nation] ?? $option->nation }} &middot; {{ $option->title }} ({{ $option->days }} {{ $option->days === 1 ? 'day' : 'days' }})</option>
          @endforeach
        </select>
        @error('itinerary_id')<span class="admin-field__error">{{ $message }}</span>@enderror
      </label>
      <label class="admin-field" for="dep-date">Departure date
        <input id="dep-date" name="departs_on" type="date" value="{{ old('departs_on') }}" required>
        @error('departs_on')<span class="admin-field__error">{{ $message }}</span>@enderror
      </label>
      <label class="admin-field" for="dep-seats">Seats
        <input id="dep-seats" name="seats" type="number" min="1" max="200" value="{{ old('seats', config('booking.default_seats')) }}" required>
        @error('seats')<span class="admin-field__error">{{ $message }}</span>@enderror
      </label>
      <label class="admin-field" for="dep-min">Minimum travellers to run
        <input id="dep-min" name="min_travelers" type="number" min="1" max="200" value="{{ old('min_travelers', config('booking.default_min_travelers')) }}" required>
        @error('min_travelers')<span class="admin-field__error">{{ $message }}</span>@enderror
      </label>
      <label class="admin-field" for="dep-cutoff">Bookings close (days before)
        <input id="dep-cutoff" name="cutoff_days" type="number" min="0" max="60" value="{{ old('cutoff_days', config('booking.default_cutoff_days')) }}" required>
        @error('cutoff_days')<span class="admin-field__error">{{ $message }}</span>@enderror
      </label>
      <div class="admin-form-actions admin-field--wide">
        <button class="admin-submit" type="submit">Add departure</button>
      </div>
    </form>
  </details>

  <div class="admin-card">
    <p class="admin-chart-card__caption">
      {{ $departuresNeedingDecision }} {{ $departuresNeedingDecision === 1 ? 'departure needs' : 'departures need' }} your decision (booking closed, minimum group not reached)
    </p>

    <form class="admin-inbox__filters" method="GET" action="{{ route('admin.dashboard') }}" role="search">
      <input type="hidden" name="tab" value="departures">
      <select name="dfilter" aria-label="Show departures">
        <option value="upcoming" @selected($departureFilters['dfilter'] === 'upcoming')>Coming up</option>
        <option value="attention" @selected($departureFilters['dfilter'] === 'attention')>Needs my decision</option>
        <option value="closed" @selected($departureFilters['dfilter'] === 'closed')>Closed to bookings</option>
        <option value="cancelled" @selected($departureFilters['dfilter'] === 'cancelled')>Cancelled</option>
        <option value="past" @selected($departureFilters['dfilter'] === 'past')>Past</option>
      </select>
      <select name="ditinerary" aria-label="Filter by itinerary">
        <option value="">All itineraries</option>
        @foreach ($itineraryOptions as $option)
          <option value="{{ $option->slug }}" @selected($departureFilters['ditinerary'] === $option->slug)>{{ $nationNames[$option->nation] ?? $option->nation }} &middot; {{ $option->title }}</option>
        @endforeach
      </select>
      <button type="submit" class="admin-submit admin-submit--small">Filter</button>
      @if ($departureFiltersActive)
        <a class="admin-inbox__clear" href="{{ route('admin.dashboard', ['tab' => 'departures']) }}">Clear</a>
      @endif
    </form>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Dates</th><th>Itinerary</th><th>Seats</th><th>Group</th><th>Status</th><th><span class="sr-only">Manage</span></th></tr></thead>
        <tbody>
          @forelse ($departures as $departure)
            <tr>
              <td>{{ $when($departure->departs_on) }}<br><small>to {{ $when($departure->endsOn()) }}</small></td>
              <td>{{ $departure->itinerary->title }}<br><small>{{ $nationNames[$departure->itinerary->nation] ?? '' }}</small></td>
              <td>{{ $departure->seatsTaken() }} / {{ $departure->seats }}</td>
              <td>
                @if ($departure->status === 'cancelled')
                  <span class="status-badge status-badge--cancelled">&mdash;</span>
                @elseif ($departure->isGuaranteed())
                  <span class="status-badge status-badge--confirmed">Will run</span>
                @elseif ($departure->needsDecision())
                  <span class="status-badge status-badge--cancellation_requested">Needs your decision</span><br><small>{{ $departure->travelersNeeded() }} short of {{ $departure->min_travelers }}</small>
                @else
                  <span class="status-badge status-badge--pending">Needs {{ $departure->travelersNeeded() }} more</span>
                @endif
              </td>
              <td>{{ ucfirst($departure->status) }}</td>
              <td><a href="{{ route('admin.departures.show', $departure) }}">Manage</a></td>
            </tr>
          @empty
            <tr><td class="admin-empty" colspan="6">{{ $departureFiltersActive ? 'No departure matches these filters.' : 'No departures are scheduled yet. Use "Schedule a departure" above.' }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>
