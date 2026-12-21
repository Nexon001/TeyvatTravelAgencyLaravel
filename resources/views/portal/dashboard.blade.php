@extends('portal.layout')
@section('title', 'My dashboard')
@section('heading', 'Welcome, '.auth()->user()->name)

@section('panel')
  @if ($next)
    @php $days = (int) \App\Support\BusinessDate::today()->diffInDays(\App\Support\BusinessDate::parse($next->check_in), false); @endphp
    <div class="portal-next">
      <p class="portal-count">{{ $days > 0 ? $days.' '.\Illuminate\Support\Str::plural('day', $days).' to go' : 'Your trip is under way' }}</p>
      <p>{{ $next->itinerary_title ?? 'Custom route' }}, {{ $date($next->check_in) }} to {{ $date($next->check_out) }}. {{ $next->statusLabel() }}.</p>
      <a href="{{ route('portal.passengers', $next) }}">Passenger records ({{ $next->passengers_count }} of {{ $next->travelers }} added)</a>
    </div>
  @else
    <p>You have no upcoming trips. <a href="{{ route('portal.packages') }}">Browse packages</a></p>
  @endif

  <dl class="portal-stats">
    <div><dt>Upcoming trips</dt><dd>{{ $upcoming->count() }}</dd></div>
    <div><dt>Amount due</dt><dd>{{ $peso($due->sum('total_amount')) }}</dd></div>
    <div><dt>Paid to date</dt><dd>{{ $peso($paidTotal) }}</dd></div>
  </dl>

  @if ($due->isNotEmpty())
    <h2>Payment deadlines</h2>
    <ul class="portal-list">
      @foreach ($due as $invoice)
        @php $late = $invoice->due_date->toDateString() < \App\Support\BusinessDate::today()->toDateString(); @endphp
        <li>
          <span><a href="{{ route('portal.invoice', $invoice->booking) }}">{{ $invoice->invoice_number }}</a>, {{ $peso($invoice->total_amount) }}</span>
          <span @class(['portal-late' => $late])>{{ $late ? 'Overdue since' : 'Due by' }} {{ $date($invoice->due_date) }}</span>
        </li>
      @endforeach
    </ul>
  @endif

  @if ($upcoming->count() > 1)
    <h2>Other upcoming trips</h2>
    <ul class="portal-list">
      @foreach ($upcoming->slice(1) as $booking)
        <li><span>{{ $booking->itinerary_title ?? 'Custom route' }}, {{ $date($booking->check_in) }}</span>
          <a href="{{ route('portal.passengers', $booking) }}">Passengers ({{ $booking->passengers_count }} of {{ $booking->travelers }})</a></li>
      @endforeach
    </ul>
  @endif

  <h2>Invoices</h2>
  <ul class="portal-list">
    @forelse ($invoices as $invoice)
      <li>
        <span><a href="{{ route('portal.invoice', $invoice->booking) }}">{{ $invoice->invoice_number }}</a> for {{ $invoice->booking->reference }}</span>
        <span>{{ $peso($invoice->total_amount) }} <b class="mb-badge portal-badge--{{ $invoice->status }}">{{ ucfirst($invoice->status) }}</b></span>
      </li>
    @empty
      <li>No invoices yet. One appears once a booking is verified and priced.</li>
    @endforelse
  </ul>

  <h2>Recent booking activity</h2>
  <ul class="portal-list">
    @forelse ($events as $event)
      <li><span>{{ $event->label() }} ({{ $event->booking->reference }})</span>
        <time>{{ $date($event->created_at->timezone(config('agency.timezone'))) }}</time></li>
    @empty
      <li>No activity yet.</li>
    @endforelse
  </ul>
@endsection
