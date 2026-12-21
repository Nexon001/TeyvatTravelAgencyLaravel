@extends('portal.layout')
@section('title', 'Packages')
@section('heading', 'Packages and availability')

@section('panel')
  <form class="account-form portal-filters" method="GET" action="{{ route('portal.packages') }}">
    <label>Nation
      <select name="nation">
        <option value="">All nations</option>
        @foreach ($nations as $slug => $name)
          <option value="{{ $slug }}" @selected(($filters['nation'] ?? '') === $slug)>{{ $name }}</option>
        @endforeach
      </select>
    </label>
    <label>Max price per person <input type="number" name="max_price" min="1" value="{{ $filters['max_price'] ?? '' }}"></label>
    <label>Max days <input type="number" name="max_days" min="1" value="{{ $filters['max_days'] ?? '' }}"></label>
    <label>Seats needed <input type="number" name="travelers" min="1" max="{{ config('booking.max_travelers_per_booking') }}" value="{{ $filters['travelers'] ?? '' }}"></label>
    <button class="btn btn-gold" type="submit">Filter</button>
    <a href="{{ route('portal.packages') }}">Clear</a>
  </form>

  <div class="mb-list">
    @forelse ($packages as $package)
      <article class="mb-card">
        <div class="mb-card__head"><span class="mb-ref">{{ $package->title }}</span><span>{{ $peso($package->price) }} per person</span></div>
        <p>{{ $nations[$package->nation] ?? ucfirst((string) $package->nation) }}, {{ $package->days }} days</p>
        @if ($package->departures->isNotEmpty())
          <ul class="portal-list">
            @foreach ($package->departures->take(3) as $departure)
              <li><span>{{ $date($departure->departs_on) }}</span><span>{{ $departure->seatsLeft() }} {{ \Illuminate\Support\Str::plural('seat', $departure->seatsLeft()) }} left</span></li>
            @endforeach
          </ul>
          <div class="account-card__actions"><a class="btn btn-outline" href="{{ route('booking', ['itinerary' => $package->slug]) }}">Book this package</a></div>
        @else
          <p class="mb-note">No open dates right now.</p>
        @endif
      </article>
    @empty
      <p>No packages match these filters.</p>
    @endforelse
  </div>
@endsection
