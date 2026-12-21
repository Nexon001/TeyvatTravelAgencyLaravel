@extends('portal.layout')
@section('title', 'Invoice '.$invoice->invoice_number)
@section('heading', 'Invoice '.$invoice->invoice_number)

@section('panel')
  <dl class="account-card__summary">
    <dt>Billed to</dt><dd>{{ $booking->name }} ({{ $booking->email }})</dd>
    <dt>Booking</dt><dd>{{ $booking->reference }}</dd>
    <dt>Issued</dt><dd>{{ $date($invoice->issue_date) }}</dd>
    <dt>Due</dt><dd>{{ $date($invoice->due_date) }}</dd>
    <dt>Status</dt><dd>{{ ucfirst($invoice->status) }}</dd>
  </dl>
  <div class="portal-scroll">
    <table class="portal-table">
      <thead><tr><th>Item</th><th>Travellers</th><th>Each</th><th>Subtotal</th></tr></thead>
      <tbody>
        @foreach ($invoice->items as $item)
          <tr><td>{{ $item->description }}</td><td>{{ $item->quantity }}</td><td>{{ $peso($item->unit_price) }}</td><td>{{ $peso($item->subtotal) }}</td></tr>
        @endforeach
      </tbody>
      <tfoot><tr><th colspan="3">Total</th><th>{{ $peso($invoice->total_amount) }}</th></tr></tfoot>
    </table>
  </div>
  @if ($booking->demoPayment)
    <p class="mb-note">A demo payment was simulated. No real money was charged.</p>
  @endif
  <p class="mb-note">Payment options are on <a href="{{ route('my-bookings') }}#booking-{{ $booking->reference }}">this booking</a>.</p>
@endsection
