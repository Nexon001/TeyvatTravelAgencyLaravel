@extends('layouts.app')

@section('title', 'My bookings')
@section('description', 'Your Teyvat Travel Services bookings.')
@section('body-class', 'chapter-profile')

@php
    $versioned = fn (string $path) => asset($path).(file_exists(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
    $date = fn (string $ymd) => \Carbon\Carbon::parse($ymd)->format('M j, Y');
@endphp

@push('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="{{ $versioned('css/account.css') }}">
@endpush

@section('content')
<section class="section account-page">
  <div class="container">
    <div class="account-card account-card--wide">
      @include('portal.tabs')
      <h1>My bookings</h1>

      @if (session('my_bookings_status'))
        <p class="account-status" role="status">{{ session('my_bookings_status') }}</p>
      @endif
      @if (session('my_bookings_error'))
        <p class="account-error" role="alert">{{ session('my_bookings_error') }}</p>
      @endif

      <div class="mb-list">
        @forelse ($bookings as $booking)
          <article class="mb-card" id="booking-{{ $booking->reference }}">
            <div class="mb-card__head">
              <span class="mb-ref">{{ $booking->reference }}</span>
              <span class="mb-badge mb-badge--{{ $booking->status }}">{{ $booking->statusLabel() }}</span>
            </div>

            <dl class="account-card__summary">
              <dt>Trip</dt><dd>{{ $nationNames[$booking->nation] ?? 'Teyvat' }} &middot; {{ $booking->itinerary_title ?? 'Custom route' }}</dd>
              <dt>Dates</dt><dd>{{ $date($booking->check_in) }} to {{ $date($booking->check_out) }}</dd>
              <dt>Travellers</dt><dd>{{ $booking->travelers }}</dd>
              <dt>Total</dt>
              <dd>
                @if ($booking->total_price !== null)
                  &#8369;{{ number_format($booking->total_price) }} <small>({{ $booking->travelers }} &times; &#8369;{{ number_format($booking->unit_price) }})</small>
                @else
                  Quoted by our desk
                @endif
              </dd>
            </dl>

            <p class="mb-note">
              @if ($booking->total_price !== null && ($booking->status !== 'cancelled' || $booking->invoices()->exists()))
                <a href="{{ route('portal.invoice', $booking) }}">View invoice</a> &middot;
              @endif
              <a href="{{ route('portal.passengers', $booking) }}">Passenger records</a>
            </p>

            @if ($booking->paid_at)
              <p class="mb-note">Payment received.</p>
            @elseif ($booking->status === 'confirmed' && $booking->paymongo_url)
              <div class="account-card__actions">
                <a class="btn btn-gold" href="{{ $booking->paymongo_url }}" target="_blank" rel="noopener">Pay with PayMongo</a>
              </div>
              @if ($booking->paymongo_checkout_id)
                <p class="mb-note">Choose card (Visa or Mastercard) or GCash at checkout, subject to availability.</p>
              @endif
            @endif

            @if ($booking->status === 'confirmed' && ! $booking->paid_at && ! $booking->demoPayment)
              <div class="mb-note">
                <strong>Pay at the travel desk</strong>
                @if (config('agency.desk_payment_instructions'))
                  <p>{{ config('agency.desk_payment_instructions') }}</p>
                @else
                  <p>Contact the travel desk for payment instructions.</p>
                @endif
                <a href="mailto:{{ config('agency.desk_email') }}?subject={{ rawurlencode('Payment instructions for '.$booking->reference) }}">Email the desk about this booking</a>
              </div>
            @endif

            @if ($booking->demoPayment)
              <p class="mb-note">Demo payment successful ({{ ucfirst($booking->demoPayment->payment_method) }}). No real money was charged.</p>
            @elseif ($booking->canStartDemoPayment())
              <div class="account-card__actions">
                <a class="btn btn-outline" href="{{ route('my-bookings.demo-payment', $booking) }}">Try demo payment</a>
              </div>
            @endif

            @if ($booking->status === 'pending')
              <p class="mb-note">The Director is checking your booking and will email you when it is confirmed.</p>
            @elseif ($booking->status === 'cancellation_requested')
              <p class="mb-note">You asked to cancel on {{ $booking->cancellation_requested_at->timezone(config('agency.timezone'))->format('M j, Y') }}. The Director will answer by email; your seats stay held until then.</p>
            @elseif ($booking->cancellation_decision === 'rejected')
              <p class="mb-note">Your cancellation request was declined{{ $booking->decision_note ? ': '.$booking->decision_note : '.' }}</p>
            @endif

            @if ($booking->canRequestCancellation())
              <details class="mb-cancel" @if (old('booking') === $booking->reference) open @endif>
                  <summary>{{ $booking->canCancelPendingDirectly() ? 'Cancel this pending booking' : 'Ask to cancel this booking' }}</summary>
                <form method="POST" action="{{ route('my-bookings.cancel', $booking) }}">
                  @csrf
                  <input type="hidden" name="booking" value="{{ $booking->reference }}">
                  <label for="reason-{{ $booking->id }}">Why do you need to cancel?</label>
                  <textarea id="reason-{{ $booking->id }}" name="reason" maxlength="500" required>{{ old('booking') === $booking->reference ? old('reason') : '' }}</textarea>
                  @if (old('booking') === $booking->reference)
                    @error('reason')<span class="field-error">{{ $message }}</span>@enderror
                  @endif
                  <div class="account-card__actions">
                  <button class="btn btn-outline" type="submit">{{ $booking->canCancelPendingDirectly() ? 'Confirm cancellation' : 'Send cancellation request' }}</button>
                  </div>
                  <p class="account-card__note">The Director decides. Nothing is cancelled until you get a reply.</p>
                </form>
              </details>
            @endif
          </article>
        @empty
          <p>You have no bookings yet.</p>
          <div class="account-card__actions">
            <a class="btn btn-gold" href="{{ route('booking') }}">Book a trip</a>
          </div>
        @endforelse
      </div>
    </div>
  </div>
</section>
@endsection
