@extends('layouts.app')

@section('title', 'Booking '.$booking->reference)
@section('description', 'Administration area.')
@section('body-class', 'chapter-profile')

@php
    $versioned = fn (string $path) => asset($path).(file_exists(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
    $when = fn (string $ymd) => \Carbon\Carbon::parse($ymd)->format('M j, Y');
@endphp

@push('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="{{ $versioned('css/account.css') }}">
<link rel="stylesheet" href="{{ $versioned('css/admin-pages.css') }}">
<link rel="stylesheet" href="{{ $versioned('css/payment-ui.css') }}">
@endpush

@section('content')
<section class="section account-page">
  <div class="container">
    <div class="account-card account-card--wide">
      <a class="ap-back" href="{{ route('admin.dashboard', ['tab' => 'bookings']) }}">&larr; Back to bookings</a>

      <div class="ap-head">
        <h1>{{ $booking->reference }}</h1>
        <span class="status-badge status-badge--{{ $booking->status }}">{{ $booking->statusLabel() }}</span>
      </div>

      @include('admin.partials.flash')

      <dl class="account-card__summary">
        <dt>Traveller</dt><dd>{{ $booking->name }}</dd>
        <dt>Email</dt><dd><a href="mailto:{{ $booking->email }}">{{ $booking->email }}</a></dd>
        <dt>Phone</dt><dd>{{ $booking->phone }}</dd>
        <dt>Account</dt><dd>{{ $booking->user ? 'Linked to '.$booking->user->email : 'Guest booking (no account linked)' }}</dd>
        <dt>Trip</dt><dd>{{ $nationName }} &middot; {{ $booking->itinerary_title ?? 'Custom route' }}</dd>
        <dt>Dates</dt><dd>{{ $when($booking->check_in) }} to {{ $when($booking->check_out) }} ({{ $booking->days }} {{ $booking->days === 1 ? 'day' : 'days' }})</dd>
        <dt>Travellers</dt><dd>{{ $booking->travelers }}</dd>
        <dt>Price</dt>
        <dd>
          @if ($booking->total_price !== null)
            &#8369;{{ number_format($booking->total_price) }} ({{ $booking->travelers }} &times; &#8369;{{ number_format($booking->unit_price) }})
          @else
            Custom route: to be quoted
          @endif
        </dd>
        <dt>Email confirmed</dt>
        <dd>
          @if ($booking->confirmed_at)
            {{ $booking->confirmed_at->timezone(config('agency.timezone'))->format('M j, Y g:i A') }}
          @elseif ($booking->isAwaitingConfirmation())
            Not yet. The seats are held until {{ $booking->confirmation_expires_at->timezone(config('agency.timezone'))->format('M j, g:i A') }}.
          @else
            No
          @endif
        </dd>
        @if ($booking->departure)
          <dt>Departure</dt>
          <dd>
            <a href="{{ route('admin.departures.show', $booking->departure) }}">{{ $when($booking->departure->departs_on) }}</a>
            &middot; {{ $booking->departure->seatsTaken() }} of {{ $booking->departure->seats }} seats taken
            &middot; {{ $booking->departure->isGuaranteed() ? 'will run' : 'needs '.$booking->departure->travelersNeeded().' more travellers' }}
          </dd>
        @endif
      </dl>

      @if ($booking->is_custom && in_array($booking->status, ['pending', 'confirmed'], true) && ! $booking->paid_at && ! $booking->paymongo_link_id && ! $booking->paymongo_checkout_id)
        <div class="ap-section">
          <h2>Custom journey quote</h2>
          <form method="POST" action="{{ route('admin.bookings.quote', $booking) }}">
            @csrf
            <label>Price per traveller (PHP)
              <input name="unit_price" type="number" min="1" max="1000000" value="{{ old('unit_price', $booking->unit_price) }}" required>
            </label>
            @error('unit_price')<span class="field-error">{{ $message }}</span>@enderror
            <button class="btn btn-gold" type="submit">Save and email quote</button>
          </form>
        </div>
      @endif

      <div class="ap-section">
        <h2>Payment checkout</h2>
        @if ($booking->demoPayment)
          <p class="payment-badge">Demo successful · {{ ucfirst($booking->demoPayment->payment_method) }} · {{ $booking->demoPayment->reference_no }}</p>
        @endif
        @if ($booking->paid_at)
          <p>Paid ({{ $booking->payment_mode }}) · &#8369;{{ number_format($booking->paid_amount / 100, 2) }} · {{ $booking->payment_id }}</p>
        @elseif ($booking->paymongo_link_id || $booking->paymongo_checkout_id)
          <p>Awaiting payment ({{ $booking->payment_mode }}).</p>
          @if ($booking->status === 'confirmed')
            <p>Checkout link <a href="{{ $booking->paymongo_url }}" target="_blank" rel="noopener">Open PayMongo checkout</a></p>
            <p>For guest bookings, share the checkout link with the traveller.</p>
          @else
            <p>This booking changed status. Review and deactivate its link in PayMongo if payment is no longer due.</p>
          @endif
          <form method="POST" action="{{ route('admin.bookings.payment-refresh', $booking) }}">
            @csrf
            <button class="btn btn-outline" type="submit">Refresh payment from PayMongo</button>
          </form>
        @elseif ($booking->status === 'confirmed' && $booking->total_price > 0)
          <p>Choose a school demo or a PayMongo checkout for this booking.</p>
          <a class="btn btn-gold" href="{{ route('admin.bookings.checkout', $booking) }}">Open payment checkout</a>
        @else
          <p>A confirmed booking with a price is required to generate a checkout.</p>
        @endif
        @if ($booking->status === 'confirmed' && $booking->total_price > 0 && ! $booking->paid_at && ! $booking->paymongo_link_id && ! $booking->paymongo_checkout_id)
          <details class="desk-payment" @if ($errors->hasAny(['method', 'receipt', 'paid_on'])) open @endif>
            <summary>Record a desk payment</summary>
            <form method="POST" action="{{ route('admin.bookings.payment-record', $booking) }}">
              @csrf
              <label>Payment method
                <select name="method" required>
                  @foreach (\App\Models\Booking::MANUAL_PAYMENT_MODES as $method)
                    <option value="{{ $method }}" @selected(old('method') === $method)>{{ ucfirst($method) }}</option>
                  @endforeach
                </select>
              </label>
              @error('method')<span class="field-error">{{ $message }}</span>@enderror
              <label>Receipt reference <input name="receipt" value="{{ old('receipt') }}" maxlength="180" required></label>
              @error('receipt')<span class="field-error">{{ $message }}</span>@enderror
              <label>Date received <input type="date" name="paid_on" value="{{ old('paid_on', now(config('agency.timezone'))->toDateString()) }}" required></label>
              @error('paid_on')<span class="field-error">{{ $message }}</span>@enderror
              <p>This records the full booking total of &#8369;{{ number_format($booking->total_price, 2) }}.</p>
              <button class="btn btn-gold" type="submit">Record payment</button>
            </form>
          </details>
        @endif
      </div>

      @if ($booking->status === 'cancellation_requested' || $booking->cancellation_reason)
        <div class="ap-section">
          <h2>Cancellation</h2>
          <p><strong>Reason given by the traveller{{ $booking->cancellation_requested_at ? ' on '.$booking->cancellation_requested_at->timezone(config('agency.timezone'))->format('M j, Y') : '' }}:</strong><br>{{ $booking->cancellation_reason }}</p>
          @if ($booking->cancellation_decision)
            <p><strong>Decision:</strong> {{ ucfirst($booking->cancellation_decision) }}@if ($booking->decision_note) &mdash; {{ $booking->decision_note }}@endif</p>
          @endif
        </div>
      @endif

      <div class="ap-section">
        <h2>What you can do</h2>
        <div class="ap-actions">
          @if ($booking->status === 'pending')
            <div class="ap-action">
              <h3>Confirm this booking</h3>
              <p>The traveller's email is confirmed. Confirming reserves the seats and emails the traveller.</p>
              <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">
                @csrf
                <div><button class="btn btn-gold" type="submit">Confirm booking</button></div>
              </form>
            </div>
          @endif

          @if ($booking->status === 'cancellation_requested')
            <div class="ap-action">
              <h3>Approve the cancellation</h3>
              <p>The booking is cancelled, the seats are free again and the traveller is emailed.</p>
              <form method="POST" action="{{ route('admin.bookings.approve-cancellation', $booking) }}">
                @csrf
                <label for="approve-note">Note for the traveller (optional)
                  <textarea id="approve-note" name="note" maxlength="500"></textarea>
                </label>
                <div><button class="btn btn-gold" type="submit">Approve cancellation</button></div>
              </form>
            </div>
            <div class="ap-action">
              <h3>Decline the cancellation</h3>
              <p>The booking stays as it was and the traveller is emailed your reason.</p>
              <form method="POST" action="{{ route('admin.bookings.decline-cancellation', $booking) }}">
                @csrf
                <label for="decline-note">Reason for the traveller
                  <textarea id="decline-note" name="note" maxlength="500"></textarea>
                </label>
                <div><button class="btn btn-outline" type="submit">Decline cancellation</button></div>
              </form>
            </div>
          @endif

          @if ($alternatives->isNotEmpty())
            <div class="ap-action">
              <h3>Move to another departure</h3>
              <p>Same itinerary, with room for {{ $booking->travelers }} {{ $booking->travelers === 1 ? 'traveller' : 'travellers' }}. The traveller is emailed the new dates.</p>
              <form method="POST" action="{{ route('admin.bookings.reschedule', $booking) }}">
                @csrf
                <label for="move-departure">New departure
                  <select id="move-departure" name="departure_id" required>
                    <option value="">Choose a date</option>
                    @foreach ($alternatives as $alternative)
                      <option value="{{ $alternative->id }}">{{ $when($alternative->departs_on) }} to {{ $when($alternative->endsOn()) }} &middot; {{ $alternative->seatsLeft() }} seats left</option>
                    @endforeach
                  </select>
                </label>
                @error('departure_id')<span class="field-error">{{ $message }}</span>@enderror
                <label for="move-note">Note for the traveller (optional)
                  <textarea id="move-note" name="note" maxlength="500"></textarea>
                </label>
                <div><button class="btn btn-outline" type="submit">Move booking</button></div>
              </form>
            </div>
          @endif

          @if (in_array($booking->status, ['pending', 'confirmed', 'cancellation_requested'], true))
            <div class="ap-action ap-action--danger">
              <h3>Cancel this booking</h3>
              <p>Use this when you need to cancel it yourself. The seats are freed and the traveller is emailed.</p>
              <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}">
                @csrf
                <label for="cancel-note">Reason for the traveller
                  <textarea id="cancel-note" name="note" maxlength="500"></textarea>
                </label>
                <div><button class="btn btn-danger" type="submit">Cancel booking</button></div>
              </form>
            </div>
          @endif

          @if (in_array($booking->status, ['unverified', 'cancelled'], true))
            <p>Nothing to do here: {{ $booking->status === 'cancelled' ? 'this booking is cancelled.' : 'the traveller has not confirmed their email yet.' }}</p>
          @endif
        </div>
      </div>

      <div class="ap-section">
        <h2>History</h2>
        <ul class="ap-history">
          @forelse ($booking->events as $event)
            <li>
              {{ $event->label() }}
              <small>{{ $event->created_at->timezone(config('agency.timezone'))->format('M j, Y g:i A') }}{{ $event->user ? ' · '.$event->user->name : '' }}</small>
              @if ($event->note)<small>{{ $event->note }}</small>@endif
            </li>
          @empty
            <li>No history recorded for this booking.</li>
          @endforelse
        </ul>
      </div>
    </div>
  </div>
</section>
@endsection
