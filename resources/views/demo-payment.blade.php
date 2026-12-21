@extends('layouts.app')

@section('title', 'School demo checkout')
@section('description', 'Simulated booking payment for a school presentation.')
@section('body-class', 'chapter-profile')

@push('head')
<link rel="stylesheet" href="{{ asset('css/account.css') }}">
<link rel="stylesheet" href="{{ asset('css/payment-ui.css') }}?v={{ filemtime(public_path('css/payment-ui.css')) }}">
@endpush

@section('content')
<section class="section account-page">
  <div class="container">
    <div class="account-card account-card--wide">
      <span class="eyebrow">School demonstration</span>
      <h1>Demo checkout</h1>
      <p>This checkout simulates a payment. No money is charged and no card or wallet details are collected.</p>
      <dl class="account-card__summary">
        <dt>Booking</dt><dd>{{ $booking->reference }}</dd>
        <dt>Amount</dt><dd>&#8369;{{ number_format($booking->total_price ?? 0, 2) }}</dd>
      </dl>

      @if (session('demo_status'))
        <p class="account-status" role="status">{{ session('demo_status') }}</p>
      @endif

      @if ($booking->demoPayment)
        <p class="account-status">Demo payment successful via {{ ucfirst($booking->demoPayment->payment_method) }}.</p>
      @elseif ($booking->canStartDemoPayment())
        <form method="POST" action="{{ $submitUrl }}" class="payment-checkout">
          @csrf
          <fieldset class="payment-fieldset">
            <legend>Payment method</legend>
            <div class="payment-methods">
              @foreach (['visa' => 'Visa', 'mastercard' => 'Mastercard', 'gcash' => 'GCash'] as $value => $label)
                <label class="payment-choice">
                  <input type="radio" name="method" value="{{ $value }}" @checked(old('method', 'visa') === $value) required>
                  <strong>{{ $label }}</strong>
                </label>
              @endforeach
            </div>
          </fieldset>
          @error('method')<p class="field-error">{{ $message }}</p>@enderror
          <label class="payment-result" for="demo-outcome">Simulated result
          <select id="demo-outcome" name="outcome" required>
            <option value="success" @selected(old('outcome') === 'success')>Successful</option>
            <option value="declined" @selected(old('outcome') === 'declined')>Declined</option>
          </select>
          </label>
          @error('outcome')<p class="field-error">{{ $message }}</p>@enderror
          <div class="account-card__actions">
            <button class="btn btn-gold" type="submit">Run demo payment</button>
          </div>
        </form>
      @else
        <p>A confirmed, priced booking without an existing payment or checkout is required.</p>
      @endif

      <p><a href="{{ $admin ? route('admin.bookings.show', $booking) : route('my-bookings') }}">Return to booking</a></p>
    </div>
  </div>
</section>
@endsection
