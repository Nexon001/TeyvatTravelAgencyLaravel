@extends('layouts.app')

@section('title', 'Confirm your booking')
@section('description', 'Confirm your Teyvat Travel Services booking.')
@section('body-class', 'chapter-profile')

@php
    $versioned = fn (string $path) => asset($path).(file_exists(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
@endphp

@push('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="{{ $versioned('css/account.css') }}">
@endpush

@section('content')
<section class="section account-page">
  <div class="container">
    <div class="account-card {{ in_array($state, ['expired', 'invalid'], true) ? 'account-card--notice' : '' }}">

      @if ($state === 'invalid')
        <h1>This link is not valid</h1>
        <p>The link may have been copied incompletely, or it has expired. Open the most recent email from us and use the link in it, or make the booking again.</p>
        <div class="account-card__actions">
          <a class="btn btn-gold" href="{{ route('booking') }}">Book again</a>
        </div>

      @elseif ($state === 'expired')
        <span class="eyebrow">Booking {{ $booking->reference }}</span>
        <h1>This booking was not confirmed in time</h1>
        <p>We hold the dates for a few hours while we wait for you to confirm your email address. That time has passed, so the dates were released for other travellers.</p>
        <p>You can book again. It only takes a minute.</p>
        <div class="account-card__actions">
          <a class="btn btn-gold" href="{{ route('booking') }}">Book again</a>
        </div>

      @else
        <span class="eyebrow">Booking {{ $booking->reference }}</span>

        @if ($state === 'ready')
          <h1>Confirm your booking</h1>
          <p>Check the details below, then press the button to confirm that this email address is yours.</p>
        @elseif ($state === 'review')
          <h1>Email confirmed</h1>
          <p>Thank you, {{ strtok($booking->name, ' ') }}. The Director will now check your booking and email you as soon as it is confirmed. Keep your reference handy: <strong>{{ $booking->reference }}</strong>.</p>
        @else
          <h1>Your booking is confirmed</h1>
          <p>Thank you, {{ strtok($booking->name, ' ') }}. Keep your reference handy: <strong>{{ $booking->reference }}</strong>.</p>
        @endif

        <dl class="account-card__summary">
          <dt>Destination</dt><dd>{{ $nationName }} &middot; {{ $booking->itinerary_title ?? 'Custom route' }}</dd>
          <dt>Stay</dt><dd>{{ $booking->days }} {{ $booking->days === 1 ? 'day' : 'days' }}</dd>
          <dt>Travellers</dt><dd>{{ $booking->travelers }}</dd>
          <dt>Check-in</dt><dd>{{ \Carbon\Carbon::parse($booking->check_in)->format('F j, Y') }}</dd>
          <dt>Check-out</dt><dd>{{ \Carbon\Carbon::parse($booking->check_out)->format('F j, Y') }}</dd>
          @if ($booking->total_price !== null)
            <dt>Total</dt><dd>&#8369;{{ number_format($booking->total_price) }} ({{ $booking->travelers }} &times; &#8369;{{ number_format($booking->unit_price) }})</dd>
          @endif
        </dl>

        @if ($state === 'ready')
          <form method="POST" action="{{ $confirmUrl }}">
            <div class="account-card__actions">
              <button class="btn btn-gold" type="submit">Confirm my booking</button>
            </div>
          </form>
          <p class="account-card__note">We are holding these dates until {{ $booking->confirmation_expires_at->timezone(config('agency.timezone'))->format('g:i A') }} Manila time.</p>
        @else
          <div class="account-card__actions">
            <a class="btn btn-gold" href="{{ route('home') }}">Back to the home page</a>
          </div>
        @endif
      @endif

    </div>
  </div>
</section>
@endsection
