@extends('account.layout')

@section('title', 'My dashboard')
@section('description', 'Your bookings and account.')

@section('account-content')
@if ($nextTrip)
  @php
    $days = $nextTrip->daysUntilStart();
    $when = match (true) {
        $days < 0 => 'Under way, ends '.$nextTrip->endsOn()->format('D j M'),
        $days === 0 => 'Starts today',
        $days === 1 => 'Starts tomorrow',
        default => 'Starts in '.$days.' days',
    };
  @endphp
  <section class="acct-ticket" aria-labelledby="next-trip-title">
    <div class="acct-ticket__trip">
      <p class="acct-ticket__when">{{ $when }}</p>
      <h2 class="acct-ticket__nation" id="next-trip-title">{{ $catalog->name($nextTrip->nation ?? '') ?? 'Teyvat' }}</h2>
      <p class="acct-ticket__route">{{ $nextTrip->itinerary_title ?? 'Custom route' }}</p>
      <dl class="acct-ticket__dates">
        <div><dt>Check-in</dt><dd>{{ $nextTrip->startsOn()->format('D j M Y') }}</dd></div>
        <div><dt>Check-out</dt><dd>{{ $nextTrip->endsOn()->format('D j M Y') }}</dd></div>
        <div><dt>Length</dt><dd>{{ $nextTrip->days }} {{ Str::plural('day', $nextTrip->days) }}, {{ $nextTrip->nights }} {{ Str::plural('night', $nextTrip->nights) }}</dd></div>
      </dl>
    </div>
    <div class="acct-ticket__stub">
      <p class="acct-ticket__label">Reference</p>
      <p class="acct-ticket__ref">{{ $nextTrip->reference }}</p>
      @include('account._status', ['booking' => $nextTrip])
      <a class="btn btn-gold btn-pill btn-sm" href="{{ route('account.bookings.show', $nextTrip->reference) }}">View booking</a>
    </div>
  </section>
@else
  <section class="acct-empty acct-empty--hero">
    <h2>No trip booked yet</h2>
    <p>Pick a nation, choose your dates, and your booking will appear here with its status.</p>
    <a class="btn btn-gold btn-pill" href="{{ route('booking') }}">Plan a stay</a>
  </section>
@endif

<section class="acct-section" aria-labelledby="counts-title">
  <h2 class="acct-h2" id="counts-title">Your bookings at a glance</h2>
  <dl class="acct-counts">
    <div><dt>Upcoming</dt><dd>{{ $counts['upcoming'] }}</dd></div>
    <div><dt>Awaiting confirmation</dt><dd>{{ $counts['awaiting'] }}</dd></div>
    <div><dt>Completed</dt><dd>{{ $counts['finished'] }}</dd></div>
    <div><dt>Cancelled</dt><dd>{{ $counts['cancelled'] }}</dd></div>
  </dl>
</section>

<section class="acct-section" aria-labelledby="activity-title">
  <h2 class="acct-h2" id="activity-title">Recent activity</h2>
  @forelse ($activity as $event)
    @if ($loop->first)<ul class="acct-activity">@endif
      <li>
        <span class="acct-activity__what">{{ $event->label() }}</span>
        <a href="{{ route('account.bookings.show', $event->booking->reference) }}">{{ $event->booking->reference }}</a>
        <time class="acct-activity__time" datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->diffForHumans() }}</time>
      </li>
    @if ($loop->last)</ul>@endif
  @empty
    <p class="acct-muted">Nothing yet. When you book, confirm or cancel a stay, it shows up here.</p>
  @endforelse
</section>
@endsection
