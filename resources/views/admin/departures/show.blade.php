@extends('layouts.app')

@section('title', 'Departure')
@section('description', 'Administration area.')
@section('body-class', 'chapter-profile')

@php
    $versioned = fn (string $path) => asset($path).(file_exists(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
    $when = fn (string $ymd) => \Carbon\Carbon::parse($ymd)->format('M j, Y');
    $open = $departure->status === 'open';
@endphp

@push('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="{{ $versioned('css/account.css') }}">
<link rel="stylesheet" href="{{ $versioned('css/admin-pages.css') }}">
@endpush

@section('content')
<section class="section account-page">
  <div class="container">
    <div class="account-card account-card--wide">
      <a class="ap-back" href="{{ route('admin.dashboard', ['tab' => 'departures']) }}">&larr; Back to departures</a>

      <div class="ap-head">
        <h1>{{ $departure->itinerary->title }}</h1>
        <span class="status-badge status-badge--{{ $departure->status === 'open' ? 'confirmed' : ($departure->status === 'closed' ? 'pending' : 'cancelled') }}">{{ ucfirst($departure->status) }}</span>
      </div>

      @include('admin.partials.flash')

      @if ($departure->needsDecision())
        <p class="ap-alert">Bookings closed on {{ $when($departure->closesOn()) }} and only {{ $departure->seatsTaken() }} of the {{ $departure->min_travelers }} travellers needed have booked. Decide below: move the travellers to another date, or cancel this departure.</p>
      @endif

      <dl class="account-card__summary">
        <dt>Dates</dt><dd>{{ $when($departure->departs_on) }} to {{ $when($departure->endsOn()) }}</dd>
        <dt>Seats</dt><dd>{{ $departure->seatsTaken() }} taken of {{ $departure->seats }} ({{ $departure->seatsLeft() }} left)</dd>
        <dt>Minimum group</dt><dd>{{ $departure->min_travelers }} &mdash; {{ $departure->isGuaranteed() ? 'reached, this departure will run' : 'needs '.$departure->travelersNeeded().' more' }}</dd>
        <dt>Bookings close</dt><dd>{{ $when($departure->closesOn()) }} ({{ $departure->cutoff_days }} days before)</dd>
      </dl>

      <div class="ap-section">
        <h2>Travellers</h2>
        @if ($bookings->isEmpty())
          <p>Nobody has booked this departure yet.</p>
        @else
          <div class="admin-table-wrap">
            <table class="ap-table">
              <thead><tr><th>Reference</th><th>Traveller</th><th>People</th><th>Status</th></tr></thead>
              <tbody>
                @foreach ($bookings as $booking)
                  <tr>
                    <td><a href="{{ route('admin.bookings.show', $booking) }}">{{ $booking->reference }}</a></td>
                    <td>{{ $booking->name }}<br><small>{{ $booking->email }}</small></td>
                    <td>{{ $booking->travelers }}</td>
                    <td><span class="status-badge status-badge--{{ $booking->status }}">{{ $booking->statusLabel() }}</span></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>

      @if ($departure->status !== 'cancelled')
        <div class="ap-section">
          <h2>What you can do</h2>
          <div class="ap-actions">
            @if ($bookings->isNotEmpty() && $targets->isNotEmpty())
              <div class="ap-action">
                <h3>Move all travellers to another departure</h3>
                <p>The {{ $travelers }} {{ $travelers === 1 ? 'traveller' : 'travellers' }} on this departure move together to another date of the same itinerary, and each is emailed.</p>
                <form method="POST" action="{{ route('admin.departures.move', $departure) }}">
                  @csrf
                  <label for="move-target">New departure
                    <select id="move-target" name="target_id" required>
                      <option value="">Choose a date</option>
                      @foreach ($targets as $target)
                        <option value="{{ $target->id }}">{{ $when($target->departs_on) }} to {{ $when($target->endsOn()) }} &middot; {{ $target->seatsLeft() }} seats left</option>
                      @endforeach
                    </select>
                  </label>
                  @error('target_id')<span class="field-error">{{ $message }}</span>@enderror
                  <label for="move-note">Note for the travellers (optional)
                    <textarea id="move-note" name="note" maxlength="500"></textarea>
                  </label>
                  <div><button class="btn btn-outline" type="submit">Move travellers</button></div>
                </form>
              </div>
            @elseif ($bookings->isNotEmpty())
              <p>No other open departure of this itinerary has room for all {{ $travelers }} travellers. Schedule another departure first, or move bookings one by one from their own pages.</p>
            @endif

            <div class="ap-action">
              <h3>Seats and minimum group</h3>
              <form method="POST" action="{{ route('admin.departures.update', $departure) }}">
                @csrf
                @method('PATCH')
                <label for="dep-seats">Seats
                  <input id="dep-seats" name="seats" type="number" min="1" max="200" value="{{ old('seats', $departure->seats) }}" required>
                </label>
                @error('seats')<span class="field-error">{{ $message }}</span>@enderror
                <label for="dep-min">Minimum travellers to run
                  <input id="dep-min" name="min_travelers" type="number" min="1" max="200" value="{{ old('min_travelers', $departure->min_travelers) }}" required>
                </label>
                @error('min_travelers')<span class="field-error">{{ $message }}</span>@enderror
                <label for="dep-cutoff">Bookings close (days before departure)
                  <input id="dep-cutoff" name="cutoff_days" type="number" min="0" max="60" value="{{ old('cutoff_days', $departure->cutoff_days) }}" required>
                </label>
                @error('cutoff_days')<span class="field-error">{{ $message }}</span>@enderror
                <div><button class="btn btn-gold" type="submit">Save</button></div>
              </form>
            </div>

            <div class="ap-action">
              <h3>{{ $open ? 'Stop new bookings' : 'Open for bookings again' }}</h3>
              <p>{{ $open ? 'Existing bookings are not touched. You can open it again later.' : 'Travellers can book this departure again.' }}</p>
              <form method="POST" action="{{ route($open ? 'admin.departures.close' : 'admin.departures.reopen', $departure) }}">
                @csrf
                <div><button class="btn btn-outline" type="submit">{{ $open ? 'Close bookings' : 'Reopen bookings' }}</button></div>
              </form>
            </div>

            <div class="ap-action ap-action--danger">
              <h3>Cancel this departure</h3>
              <p>Cancels the departure and all {{ $bookings->count() }} {{ $bookings->count() === 1 ? 'booking' : 'bookings' }} on it, frees the seats, and emails every traveller.</p>
              <form method="POST" action="{{ route('admin.departures.cancel', $departure) }}">
                @csrf
                <label for="cancel-note">Note for the travellers (optional)
                  <textarea id="cancel-note" name="note" maxlength="500"></textarea>
                </label>
                <label class="ap-check" for="cancel-confirm">
                  <input id="cancel-confirm" name="confirm" type="checkbox" value="1"> I understand this cancels every booking on this departure
                </label>
                @error('confirm')<span class="field-error">{{ $message }}</span>@enderror
                <div><button class="btn btn-danger" type="submit">Cancel departure</button></div>
              </form>
            </div>
          </div>
        </div>
      @endif
    </div>
  </div>
</section>
@endsection
