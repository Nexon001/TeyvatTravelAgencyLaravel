@extends('account.layout')

@section('title', 'Tour packages')
@section('description', 'Browse and book packages.')

@section('account-content')
<h2 class="acct-h2">Tour packages</h2>
@if (session('status'))<p class="acct-flash acct-flash--ok" role="status">{{ session('status') }}</p>@endif
@foreach ($errors->all() as $error)<p class="acct-error" role="alert">{{ $error }}</p>@endforeach

<form class="acct-panel">
  <label class="acct-field">Search <input name="q" value="{{ $f['q'] ?? '' }}"></label>
  <label class="acct-field">Max price per person <input name="max" type="number" min="0" value="{{ $f['max'] ?? '' }}"></label>
  <label><input type="checkbox" name="available" value="1" @checked($f['available'] ?? false)> Available only</label>
  <button class="btn btn-outline btn-pill btn-sm">Filter</button>
</form>

@forelse ($packages as $p)
  <section class="acct-panel">
    <h3 class="acct-h3">{{ $p->title }}</h3>
    <p>{{ $p->days }} days · ₱{{ number_format($p->price, 2) }} per person · {{ $p->slots_left }} slots left</p>
    @if ($p->slots_left > 0)
      <form method="POST" action="{{ route('account.packages.book', $p->id) }}">
        @csrf
        <label class="acct-field">Departure date <input type="date" name="check_in" required></label>
        <label class="acct-field">Travellers <input type="number" name="travellers" value="1" min="1" max="{{ min(20, $p->slots_left) }}" required></label>
        <label class="acct-field">Phone <input type="tel" name="phone" value="{{ auth()->user()->customer?->phone }}" maxlength="40" required></label>
        <button class="btn btn-gold btn-pill btn-sm">Book package</button>
      </form>
    @else
      <p class="acct-muted">Fully booked.</p>
    @endif
  </section>
@empty
  <p class="acct-muted">No packages match.</p>
@endforelse

<h2 class="acct-h2">My invoices</h2>
@forelse ($bookings as $b)
  <section class="acct-panel">
    <h3 class="acct-h3">{{ $b->invoice_reference }} · {{ $b->title ?? 'Custom stay' }}</h3>
    <p>{{ $b->check_in }}, {{ $b->status }}.
      @if ($b->status !== 'cancelled')
        Pay by {{ $b->payment_deadline }}. {{ $b->days_to_go >= 0 ? $b->days_to_go.' days to go.' : '' }}
      @endif
    </p>
    <ul>
      @foreach ($b->items as $item)
        <li>{{ $item->description }}: {{ $item->quantity }} × ₱{{ number_format($item->unit_price, 2) }} = ₱{{ number_format($item->line_total, 2) }}</li>
      @endforeach
    </ul>
    <p><strong>Total ₱{{ number_format($b->total_amount, 2) }}</strong></p>
    <a href="{{ route('account.passengers', $b->id) }}">Passenger records</a>
  </section>
@empty
  <p class="acct-muted">No invoices yet.</p>
@endforelse
@endsection
