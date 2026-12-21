@extends('layouts.app')

@section('title', 'Payment checkout')
@section('description', 'Choose a payment checkout for a booking.')
@section('body-class', 'chapter-profile')

@php
  $versioned = fn (string $path) => asset($path).'?v='.filemtime(public_path($path));
  $demoAvailable = $booking->canStartDemoPayment();
@endphp

@push('head')
<link rel="stylesheet" href="{{ $versioned('css/account.css') }}">
<link rel="stylesheet" href="{{ $versioned('css/payment-ui.css') }}">
<script src="{{ $versioned('js/payment-ui.js') }}" defer></script>
@endpush

@section('content')
<section class="section account-page">
  <div class="container">
    <div class="account-card account-card--wide payment-checkout">
      <a class="payment-back" href="{{ route('admin.bookings.show', $booking) }}">← Back to booking</a>
      <span class="eyebrow">Booking payment</span>
      <h1>Payment checkout</h1>
      @include('admin.partials.flash')
      <div class="payment-summary">
        <div><span>Booking reference</span><strong>{{ $booking->reference }}</strong></div>
        <div><span>Booking total</span><strong>₱{{ number_format($booking->total_price ?? 0, 2) }}</strong></div>
      </div>

      @if ($booking->status !== 'confirmed' || ! $booking->total_price || $booking->paid_at || $booking->paymongo_link_id || $booking->paymongo_checkout_id)
        <p>This booking is not available for a new checkout. Return to the booking for its payment status.</p>
      @else
        <form method="POST" action="{{ route('admin.bookings.checkout.store', $booking) }}" data-payment-checkout>
          @csrf
          <fieldset class="payment-fieldset">
            <legend>Checkout type</legend>
            @if ($demoAvailable)
              <label class="payment-choice">
                <input type="radio" name="provider" value="demo" @checked(old('provider', 'demo') === 'demo')>
                <span><strong>School demo</strong><small>Simulated payment. No money is charged.</small></span>
              </label>
            @endif
            <label class="payment-choice">
              <input type="radio" name="provider" value="paymongo" @checked(old('provider', $demoAvailable ? 'demo' : 'paymongo') === 'paymongo')>
              <span><strong>PayMongo checkout</strong><small>Creates a provider checkout link.</small></span>
            </label>
            @error('provider')<p class="field-error">{{ $message }}</p>@enderror
          </fieldset>
          @if ($demoAvailable)
            <fieldset class="payment-fieldset" data-demo-options>
              <legend>Demo payment method</legend>
              <div class="payment-methods">
                @foreach (['visa' => 'Visa', 'mastercard' => 'Mastercard', 'gcash' => 'GCash'] as $value => $label)
                  <label class="payment-choice">
                    <input type="radio" name="method" value="{{ $value }}" @checked(old('method', 'visa') === $value)>
                    <strong>{{ $label }}</strong>
                  </label>
                @endforeach
              </div>
              @error('method')<p class="field-error">{{ $message }}</p>@enderror
              <label class="payment-result">Simulated result
                <select name="outcome">
                  <option value="success" @selected(old('outcome') !== 'declined')>Successful</option>
                  <option value="declined" @selected(old('outcome') === 'declined')>Declined</option>
                </select>
              </label>
              @error('outcome')<p class="field-error">{{ $message }}</p>@enderror
            </fieldset>
          @endif
          <button class="btn btn-gold payment-submit" type="submit">Continue with checkout</button>
        </form>
      @endif
    </div>
  </div>
</section>
@endsection
