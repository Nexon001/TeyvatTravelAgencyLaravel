@extends('account.layout')

@section('title', 'My bookings')
@section('description', 'All your bookings and their status.')

@section('account-content')
<div class="acct-section-head">
  <h2 class="acct-h2">My bookings</h2>
  <a class="btn btn-outline btn-pill btn-sm" href="{{ route('booking') }}">Plan a new stay</a>
</div>

<nav class="acct-tabs" aria-label="Filter bookings">
  @foreach ($filters as $key => $label)
    <a href="{{ route('account.bookings', ['show' => $key]) }}" @if ($filter === $key) aria-current="true" @endif>{{ $label }}</a>
  @endforeach
</nav>

@forelse ($bookings as $booking)
  @if ($loop->first)<ul class="acct-bookings">@endif
    <li>
      <a class="acct-booking" href="{{ route('account.bookings.show', $booking->reference) }}">
        <span class="acct-booking__trip">
          <strong>{{ $catalog->name($booking->nation ?? '') ?? 'Teyvat' }}</strong>
          <span>{{ $booking->itinerary_title ?? 'Custom route' }}</span>
        </span>
        <span class="acct-booking__dates">
          {{ $booking->startsOn()->format('j M') }} to {{ $booking->endsOn()->format('j M Y') }}
          <small>{{ $booking->days }} {{ Str::plural('day', $booking->days) }}</small>
        </span>
        <span class="acct-booking__ref">{{ $booking->reference }}</span>
        @include('account._status', ['booking' => $booking])
      </a>
    </li>
  @if ($loop->last)</ul>@endif
@empty
  <div class="acct-empty">
    @if ($filter === 'upcoming')
      <h3>No upcoming bookings</h3>
      <p>Your next stay will show up here as soon as you book it.</p>
      <a class="btn btn-gold btn-pill btn-sm" href="{{ route('booking') }}">Plan a stay</a>
    @elseif ($filter === 'past')
      <h3>No completed trips yet</h3>
      <p>Stays that have ended are listed here.</p>
    @elseif ($filter === 'cancelled')
      <h3>No cancelled bookings</h3>
      <p>Bookings you cancel are kept here for your records.</p>
    @else
      <h3>You have no bookings yet</h3>
      <p>Book while logged in and the stay is added to this list.</p>
      <a class="btn btn-gold btn-pill btn-sm" href="{{ route('booking') }}">Plan a stay</a>
    @endif
  </div>
@endforelse

{{ $bookings->links('account.pagination') }}
<p class="acct-muted acct-note">Made a booking as a guest before you had an account? It is not listed here. Contact the desk at <a href="mailto:{{ config('app.desk_email') }}">{{ config('app.desk_email') }}</a> if you need help with it.</p>
@endsection
