@extends('layouts.app')

@section('title', 'Book your stay')
@section('description', 'Choose an itinerary, pick one of its departure dates, and book your seats for your group.')
@section('body-class', 'chapter-profile')

@php
    // Same cache-busting idea as the layout's $jsUrl (that closure isn't visible inside child sections).
    $versioned = fn (string $path) => asset($path).(file_exists(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
    $minDays = (int) config('booking.min_days');
    $maxCustom = (int) config('booking.max_custom_days');
    $maxTravelers = (int) config('booking.max_travelers_per_booking');
@endphp

@push('head')
<link rel="stylesheet" href="{{ $versioned('css/booking.css') }}">
@endpush

@section('content')
<section class="bk-hero">
  <div class="container">
    {{-- Goes back to the page the traveller came from (script in booking.js); plain link to the home page otherwise. --}}
    <a class="btn btn-ghost-light btn-pill btn-sm bk-back" id="bk-back" href="{{ route('home') }}">
      <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>Back
    </a>
    <div class="bk-hero__eyebrow">Teyvat Travel <span aria-hidden="true">/</span> Reservations</div>
    <h1>Plan your stay</h1>
    <p>Explore destinations, choose a departure, and bring your journey together.</p>
    <nav class="bk-progress" aria-label="Booking steps">
      <a href="#bk-where" data-booking-step="1" aria-current="step"><span>01</span> Destination</a>
      <a href="#bk-dates" data-booking-step="2"><span>02</span> Departure</a>
      <a href="#details" data-booking-step="3"><span>03</span> Your details</a>
    </nav>
  </div>
</section>

<div class="container bk-page no-js" id="booking-app" data-config="{{ json_encode($config) }}">
  <noscript>
    <div class="contact-alert contact-alert--err">
      Booking needs JavaScript. Please turn it on, or email us at
      <a href="mailto:{{ config('agency.desk_email') }}">{{ config('agency.desk_email') }}</a>.
    </div>
  </noscript>

  <form class="bk-form" id="bk-form" action="{{ route('booking.store') }}" method="POST">
    @csrf
    {{-- Filled in by booking.js: a package sends departure_id, a custom route sends check_in and days. --}}
    <input type="hidden" name="departure_id" id="bk-departure-id">
    <input type="hidden" name="travelers" id="bk-travelers" value="1">
    <input type="hidden" name="check_in" id="bk-check-in">
    <input type="hidden" name="days" id="bk-days">

    <div class="bk-steps bk-layout" id="bk-steps">

      {{-- 1. Nation + itinerary --}}
      <section class="bk-card bk-where" id="bk-where" aria-labelledby="bk-where-title">
        <div class="bk-card__head">
          <span class="bk-section-label">01 <span>Destination</span></span>
          <h2 id="bk-where-title">Where to?</h2>
          <p class="bk-note">Choose a nation to explore its itineraries.</p>
        </div>

        <div class="bk-nation-grid" role="radiogroup" aria-labelledby="bk-where-title">
          @foreach ($nations as $slug => $n)
            <label class="bk-nation">
              <input type="radio" name="nation" value="{{ $slug }}" data-name="{{ $n['name'] }}" data-image="{{ asset('images/nations/'.$slug.'-hero.jpg') }}" @checked($preselect['nation'] === $slug)>
              <span class="bk-nation__body">
                <img src="{{ asset('images/nations/'.$slug.'-hero.jpg') }}" alt="" loading="lazy">
                <strong>{{ $n['name'] }}</strong>
                <small>{{ $n['keywords'] }}</small>
              </span>
            </label>
          @endforeach
        </div>

        <div class="bk-trips" id="bk-trips">
          <h3 class="bk-trips__title">Itinerary</h3>
          <p class="bk-where-empty" id="bk-trips-empty">Pick a nation to see its itineraries.</p>

          @foreach ($nations as $slug => $n)
            <div class="bk-trip-group" data-nation="{{ $slug }}" role="radiogroup" aria-label="{{ $n['name'] }} itineraries" hidden>
              @foreach ($n['itineraries'] as $it)
                <label class="bk-trip">
                  <input type="radio" name="itinerary" value="{{ $it['id'] }}" data-nation="{{ $slug }}" data-days="{{ $it['days'] }}" data-title="{{ $it['title'] }}" data-price="{{ $it['price'] }}" @checked($preselect['itinerary'] === $it['id'])>
                  <span class="bk-trip__body">
                    <img src="{{ asset($it['image']) }}" alt="" loading="lazy">
                    <span class="bk-trip__text">
                      @if (!empty($it['signature']))
                        <span class="bk-trip__ribbon">Signature</span>
                      @endif
                      <strong>{{ $it['title'] }}</strong>
                      <small>{{ $it['days'] }} {{ $it['days'] === 1 ? 'day' : 'days' }} / {{ $it['nights'] }} {{ $it['nights'] === 1 ? 'night' : 'nights' }}</small>
                      <small class="bk-trip__price">&#8369;{{ number_format($it['price']) }} <span>per person</span></small>
                    </span>
                  </span>
                </label>
              @endforeach
            </div>
          @endforeach

          <label class="bk-trip bk-trip--custom" id="bk-trip-custom" hidden>
            <input type="radio" name="itinerary" value="custom" data-title="Custom route">
            <span class="bk-trip__body">
              <span class="bk-trip__icon" aria-hidden="true"><svg class="icon"><use href="#i-compass"/></svg></span>
              <span class="bk-trip__text">
                <strong>Custom route</strong>
                <small>Our desk plans it with you. Pick your own start date and length.</small>
              </span>
            </span>
          </label>
        </div>
      </section>

      <div class="bk-flow">

      {{-- 2. Dates: the departures of a package, or a start date and length for a custom route --}}
      <section class="bk-card bk-length" id="bk-dates" aria-labelledby="bk-length-title">
        <div class="bk-card__head">
          <span class="bk-section-label">02 <span>Departure</span></span>
          <h2 id="bk-length-title">When do you want to go?</h2>
          <p class="bk-note" id="bk-dates-note">Pick an itinerary first</p>
        </div>

        <p class="bk-where-empty" id="bk-dates-empty">Choose an itinerary to see its departure dates.</p>

        {{-- Package: one of its scheduled departures --}}
        <div id="bk-departures-panel" hidden>
          <div class="bk-stay-grid bk-stay-grid--dep" id="bk-departures" role="radiogroup" aria-labelledby="bk-length-title"></div>
          <p class="bk-hint" id="bk-dep-status" role="status" aria-live="polite"></p>
        </div>

        {{-- Custom route: the traveller proposes a start date and a length --}}
        <div id="bk-custom-panel" hidden>
          <label for="bk-custom-date">Preferred start date</label>
          <input type="date" id="bk-custom-date" min="{{ $config['earliest'] }}" max="{{ $config['latest'] }}">
          <label for="bk-custom-days">Number of days</label>
          <div class="bk-stepper">
            <button type="button" data-step="-1" data-for="days" aria-label="One day fewer">&minus;</button>
            <input type="number" id="bk-custom-days" inputmode="numeric" min="{{ $minDays }}" max="{{ $maxCustom }}" value="{{ $minDays + 2 }}" aria-describedby="bk-custom-hint">
            <button type="button" data-step="1" data-for="days" aria-label="One day more">+</button>
          </div>
          <p class="bk-hint" id="bk-custom-hint">{{ $minDays }} to {{ $maxCustom }} days. Our team will contact you with a plan and a price.</p>
        </div>
      </section>

      <div class="bk-main">

        <aside class="bk-side">
          {{-- 3. Trip summary --}}
          <section class="bk-card bk-summary" aria-labelledby="bk-sum-title">
            <div class="bk-summary__visual">
              <img id="sum-image" src="{{ asset('images/nations/liyue-hero.jpg') }}" alt="" loading="lazy">
              <span id="sum-image-label">Your destination</span>
            </div>
            <div class="bk-summary__body">
            <span class="bk-section-label">Live summary</span>
            <h2 id="bk-sum-title">Your trip</h2>
            <p class="bk-sum-length" id="sum-length">Choose an itinerary</p>
            <span class="bk-badge bk-badge--idle" id="sum-badge">Choose a date</span>
            <dl class="bk-sum-dates">
              <div class="bk-sum-dest"><dt>Destination</dt><dd id="sum-dest">&mdash;</dd></div>
              <div><dt>Check-in</dt><dd id="sum-in">&mdash;</dd></div>
              <div><dt>Check-out</dt><dd id="sum-out">&mdash;</dd></div>
              <div class="bk-sum-trav">
                <dt><label for="bk-trav-count">Travellers</label></dt>
                <dd>
                  <div class="bk-stepper">
                    <button type="button" data-step="-1" data-for="travelers" aria-label="One traveller fewer" disabled>&minus;</button>
                    <input type="number" id="bk-trav-count" inputmode="numeric" min="1" max="{{ $maxTravelers }}" value="1" disabled>
                    <button type="button" data-step="1" data-for="travelers" aria-label="One traveller more" disabled>+</button>
                  </div>
                </dd>
              </div>
              <div><dt>Price per person</dt><dd id="sum-unit">&mdash;</dd></div>
              <div class="bk-sum-total"><dt>Total</dt><dd id="sum-total">&mdash;</dd></div>
            </dl>
            <div class="bk-sum-msg" id="sum-msg" role="status" aria-live="polite"></div>
            </div>
          </section>

          {{-- 5. Details --}}
          <section class="bk-card bk-details" id="details" aria-labelledby="bk-details-title">
            <span class="bk-section-label">03 <span>Your details</span></span>
            <h2 id="bk-details-title">Your details</h2>
            <p class="bk-note">Add your contact information so we can send your booking confirmation.</p>
            <div class="bk-fields">
              {{-- Honeypot: people never see this; bots fill it in and are turned away. --}}
              <div class="contact-hp" aria-hidden="true">
                <label for="bk-extra">Leave this empty</label>
                <input id="bk-extra" name="bk_extra" type="text" tabindex="-1" autocomplete="off">
              </div>
              <div class="contact-field">
                <label for="bk-name">Full name</label>
                <input id="bk-name" name="name" type="text" autocomplete="name" maxlength="120" required>
                <span class="contact-error" id="bk-err-name" data-error-for="name"></span>
              </div>
              <div class="contact-field">
                <label for="bk-email">Email</label>
                <input id="bk-email" name="email" type="email" autocomplete="email" inputmode="email" maxlength="255" required>
                <span class="contact-error" id="bk-err-email" data-error-for="email"></span>
              </div>
              <div class="contact-field">
                <label for="bk-phone">Phone</label>
                <input id="bk-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" maxlength="30" pattern="[0-9+\(\)\s.\-]{7,30}" title="Digits, spaces, + or -. {{ config('agency.phone_digits.min') }} to {{ config('agency.phone_digits.max') }} digits." required>
                <span class="contact-error" id="bk-err-phone" data-error-for="phone"></span>
              </div>
            </div>
            <div class="contact-alert contact-alert--err" id="bk-form-error" role="alert" hidden></div>
            <button type="submit" class="btn btn-gold btn-lg btn-block" id="bk-submit" disabled>Book my seats</button>
          <p class="bk-fine">We email you a link to confirm your address. Bookings with plenty of seats are confirmed automatically. Nearly full departures and custom routes need the Director's review. Nothing is charged yet.</p>
          </section>
        </aside>
      </div>
      </div>{{-- /.bk-flow --}}
    </div>

    {{-- Confirmation --}}
    <section class="bk-card bk-done" id="bk-done" aria-labelledby="bk-done-title" tabindex="-1" hidden>
      <span class="bk-done__icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
      <h2 id="bk-done-title">Booking received</h2>
      <p class="bk-done__lead" id="done-lead"></p>
      <dl class="bk-done__grid">
        <div><dt>Reference</dt><dd id="done-ref"></dd></div>
        <div><dt>Destination</dt><dd id="done-dest"></dd></div>
        <div><dt>Stay</dt><dd id="done-length"></dd></div>
        <div><dt>Check-in</dt><dd id="done-in"></dd></div>
        <div><dt>Check-out</dt><dd id="done-out"></dd></div>
        <div><dt>Travellers</dt><dd id="done-travelers"></dd></div>
        <div><dt>Total</dt><dd id="done-total"></dd></div>
      </dl>
      <div class="bk-done__actions">
        <a class="btn btn-gold" href="{{ route('home') }}">Back to home</a>
        <button type="button" class="btn btn-outline" id="bk-again">Book another stay</button>
      </div>
    </section>

    {{-- Mobile summary bar (hidden on wide screens by CSS) --}}
    <div class="bk-bar" id="bk-bar">
      <div class="bk-bar__text">
        <strong id="bar-title">Choose an itinerary</strong>
        <span id="bar-sub">Then pick a date</span>
      </div>
      <button type="button" class="btn btn-gold" id="bar-btn" disabled>Continue</button>
    </div>
  </form>
</div>
@endsection

@section('scripts')
<script src="{{ $versioned('js/booking.js') }}" defer></script>
@endsection
