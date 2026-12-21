@extends('account.layout')

@section('title', 'Booking '.$booking->reference)
@section('description', 'Booking details and history.')

@section('account-content')
<p class="acct-back"><a href="{{ route('account.bookings') }}">Back to my bookings</a></p>

<div class="acct-section-head">
  <div>
    <h2 class="acct-h2">{{ $catalog->name($booking->nation ?? '') ?? 'Teyvat' }}: {{ $booking->itinerary_title ?? 'Custom route' }}</h2>
    <p class="acct-muted">Reference <strong class="acct-ref">{{ $booking->reference }}</strong></p>
  </div>
  @include('account._status', ['booking' => $booking])
</div>

<div class="acct-columns">
  <section class="acct-panel" aria-labelledby="stay-title">
    <h3 class="acct-h3" id="stay-title">Your stay</h3>
    <dl class="acct-facts">
      <div><dt>Check-in</dt><dd>{{ $booking->startsOn()->format('l, j F Y') }}</dd></div>
      <div><dt>Check-out</dt><dd>{{ $booking->endsOn()->format('l, j F Y') }}</dd></div>
      <div><dt>Length</dt><dd>{{ $booking->days }} {{ Str::plural('day', $booking->days) }}, {{ $booking->nights }} {{ Str::plural('night', $booking->nights) }}</dd></div>
      <div><dt>Type</dt><dd>{{ $booking->is_custom ? 'Custom route' : 'Ready-made package' }}</dd></div>
      <div><dt>Booked on</dt><dd>{{ $booking->created_at->format('j F Y') }}</dd></div>
    </dl>

    <h3 class="acct-h3">Contact details on this booking</h3>
    <dl class="acct-facts">
      <div><dt>Name</dt><dd>{{ $booking->name }}</dd></div>
      <div><dt>Email</dt><dd>{{ $booking->email }}</dd></div>
      <div><dt>Phone</dt><dd>{{ $booking->phone }}</dd></div>
    </dl>
  </section>

  <section class="acct-panel" aria-labelledby="history-title">
    <h3 class="acct-h3" id="history-title">History</h3>
    <ol class="acct-timeline">
      @forelse ($booking->events as $event)
        <li class="acct-timeline__item acct-timeline__item--{{ $event->type }}">
          <strong>{{ $event->label() }}</strong>
          @if ($event->note)<span>{{ $event->note }}</span>@endif
          <time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->format('j M Y, g:i A') }}</time>
        </li>
      @empty
        {{-- Bookings made before the history was kept. --}}
        <li class="acct-timeline__item acct-timeline__item--booked">
          <strong>{{ \App\Models\BookingEvent::LABELS['booked'] }}</strong>
          <time datetime="{{ $booking->created_at->toIso8601String() }}">{{ $booking->created_at->format('j M Y, g:i A') }}</time>
        </li>
      @endforelse
    </ol>
  </section>
</div>

<section class="acct-panel acct-cancel" aria-labelledby="cancel-title">
  <h3 class="acct-h3" id="cancel-title">Change or cancel</h3>
  @if ($booking->isCancellableByCustomer())
    <p>This booking is still waiting for the desk, so you can cancel it here. The days you held are released right away.</p>
    <details class="acct-confirm">
      <summary class="btn btn-outline btn-pill btn-sm">Cancel this booking</summary>
      <form method="POST" action="{{ route('account.bookings.cancel', $booking->reference) }}">
        @csrf
        <label class="acct-field" for="cancel-reason">Reason (optional)
          <textarea id="cancel-reason" name="reason" maxlength="300" rows="3" placeholder="Tell us why, if you like">{{ old('reason') }}</textarea>
        </label>
        @error('reason')<p class="acct-error" role="alert">{{ $message }}</p>@enderror
        <p class="acct-muted">Cancelling cannot be undone. You would need to book again.</p>
        <button type="submit" class="btn btn-danger btn-pill btn-sm">Yes, cancel booking {{ $booking->reference }}</button>
      </form>
    </details>
  @elseif ($booking->status === 'cancelled')
    <p>This booking is cancelled. You can plan a new stay any time.</p>
  @elseif ($booking->isFinished())
    <p>This stay is over, so there is nothing to change.</p>
  @else
    <p>The desk has already confirmed this booking, so changes and cancellations go through them. Email <a href="mailto:{{ config('app.desk_email') }}">{{ config('app.desk_email') }}</a> and quote {{ $booking->reference }}.</p>
  @endif
</section>
@endsection
