@extends('layouts.app')

@section('title', 'Admin dashboard')
@section('description', 'Administration area.')
@section('body-class', 'chapter-profile')

@php
    $versioned = fn (string $path) => asset($path).(file_exists(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
@endphp

@push('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="{{ $versioned('css/auth.css') }}">
<link rel="stylesheet" href="{{ $versioned('css/admin.css') }}">
@endpush

@section('content')
<section class="auth-page">
  <div class="container">
    {{-- Sidebar tabs switch between the home dashboard and admin work areas. --}}
    <div class="admin-workspace">
      <header class="admin-greeting">
        <h1 class="admin-title">Hello Director!</h1>
      </header>

      <aside class="admin-sidebar">
        <p class="admin-sidebar__label">WORKSPACE</p>
        <div class="admin-tabs" role="tablist" aria-label="Admin sections" aria-orientation="vertical">
          <button class="admin-tab" id="admin-tab-home" type="button" role="tab" aria-controls="admin-panel-home" aria-selected="true" tabindex="0" data-admin-tab="home">Home</button>
          <button class="admin-tab" id="admin-tab-bookings" type="button" role="tab" aria-controls="admin-panel-bookings" aria-selected="false" tabindex="-1" data-admin-tab="bookings">Bookings</button>
          <button class="admin-tab" id="admin-tab-itineraries" type="button" role="tab" aria-controls="admin-panel-itineraries" aria-selected="false" tabindex="-1" data-admin-tab="itineraries">Itineraries</button>
          <button class="admin-tab" id="admin-tab-inquiries" type="button" role="tab" aria-controls="admin-panel-inquiries" aria-selected="false" tabindex="-1" data-admin-tab="inquiries">Inquiries
            @if ($openCount > 0)<span class="admin-tab__badge{{ $overdueCount > 0 ? ' admin-tab__badge--overdue' : '' }}" aria-label="{{ $openCount }} unanswered{{ $overdueCount > 0 ? ', '.$overdueCount.' overdue' : '' }}">{{ $openCount }}</span>@endif</button>
          <button class="admin-tab" id="admin-tab-customers" type="button" role="tab" aria-controls="admin-panel-customers" aria-selected="false" tabindex="-1" data-admin-tab="customers">Customers</button>
        </div>
        <p class="admin-sidebar__note">Travel operations overview.</p>
      </aside>

      <div class="admin-content">
        @if ($activeTab !== 'home')
          {{-- Tells admin.js which tab to open: set from the address (?tab=), a filter, a page change or a reply. --}}
          <span hidden data-admin-start-tab="{{ $activeTab }}"></span>
        @endif
        {{-- Overview numbers and charts, worked out from the bookings and accounts tables (App\Services\DashboardStats). --}}
        <section class="admin-panel admin-panel--active" id="admin-panel-home" role="tabpanel" aria-labelledby="admin-tab-home" data-admin-panel="home">
          <div class="admin-home-heading">
            <div>
              <h2 class="admin-panel__heading">Home</h2>
              <p class="admin-panel__intro">Travel activity at a glance.</p>
            </div>
          </div>

          @php
            $statCards = [
              ['Bookings', $summary['bookings'], 'Excluding cancelled'],
              ['Confirmed', $summary['confirmed'], 'Confirmed status'],
              ['Travelers', $summary['travelers'], 'Registered accounts'],
              ['Itineraries', $summary['itineraries'], 'Across '.$summary['nations'].' nations'],
            ];
            $monthlyAria = collect($monthly)->map(fn ($month) => $month['label'].' '.$month['count'])->implode(', ');
          @endphp

          {{-- data-count-up: hero.js counts the numbers up from 0 when the page opens. The real values are already in the HTML. --}}
          <div class="admin-stat-grid" data-count-up>
            @foreach ($statCards as [$statLabel, $statValue, $statHint])
              <article class="admin-stat-card">
                <span class="admin-stat-card__label">{{ $statLabel }}</span>
                <strong class="admin-stat-card__value">{{ number_format($statValue) }}</strong>
                <span class="admin-stat-card__hint">{{ $statHint }}</span>
              </article>
            @endforeach
          </div>

          <div class="admin-home-charts">
            <section class="admin-chart-card">
              <h3 class="admin-chart-card__heading">Monthly bookings</h3>
              <p class="admin-chart-card__caption">Bookings received · {{ collect($monthly)->first()['label'] }} to {{ collect($monthly)->last()['label'] }}</p>
              <div class="admin-chart-bars" role="img" aria-label="Monthly bookings: {{ $monthlyAria }}.">
                @foreach ($monthly as $month)
                  <div class="admin-chart-column" aria-hidden="true">
                    <span class="admin-chart-column__value">{{ $month['count'] }}</span>
                    <span class="admin-chart-column__track"><span class="admin-chart-column__bar" style="--bar-height:{{ $month['percent'] }}%"></span></span>
                    <span class="admin-chart-column__month">{{ $month['label'] }}</span>
                  </div>
                @endforeach
              </div>
            </section>

            <section class="admin-chart-card">
              <h3 class="admin-chart-card__heading">Best-selling itineraries</h3>
              <p class="admin-chart-card__caption">Booking counts by itinerary</p>
              <ol class="admin-ranking">
                @forelse ($topItineraries as $itinerary)
                  <li>
                    <div class="admin-ranking__heading"><span>{{ $itinerary['label'] }}</span><strong>{{ $itinerary['count'] }}</strong></div>
                    <div class="admin-ranking__track"><span class="admin-ranking__bar" style="--rank-width:{{ $itinerary['percent'] }}%"></span></div>
                  </li>
                @empty
                  <li class="admin-ranking__empty">No itinerary has been booked yet.</li>
                @endforelse
              </ol>
            </section>
          </div>
        </section>

        {{-- Booking filters and table preview. --}}
        <section class="admin-panel" id="admin-panel-bookings" role="tabpanel" aria-labelledby="admin-tab-bookings" data-admin-panel="bookings" hidden>
        <h2 class="admin-panel__heading">Bookings</h2>
        <p class="admin-panel__intro">Find a booking and review its status.</p>
        <div class="admin-card">
          <form class="admin-form-grid" data-admin-demo-form>
            <label class="admin-field" for="booking-search">Booking reference or customer
              <input id="booking-search" name="search" type="search" placeholder="e.g. TT-1042 or name">
            </label>
            <label class="admin-field" for="booking-status">Booking status
              <select id="booking-status" name="status">
                <option value="">All statuses</option>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </label>
            <div class="admin-form-actions admin-field--wide">
              <button class="admin-submit" type="submit">Filter bookings</button>
              <p class="admin-form-status" role="status" aria-live="polite" data-admin-status hidden></p>
            </div>
          </form>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Reference</th><th>Customer</th><th>Stay</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody><tr><td class="admin-empty" colspan="5">Booking records are coming soon.</td></tr></tbody>
            </table>
          </div>
        </div>
        </section>

      {{-- Itinerary editor form. --}}
      <section class="admin-panel" id="admin-panel-itineraries" role="tabpanel" aria-labelledby="admin-tab-itineraries" data-admin-panel="itineraries" hidden>
        <h2 class="admin-panel__heading">Itineraries</h2>
        <p class="admin-panel__intro">Draft a travel package with its destination and trip details.</p>
        <form class="admin-card" data-admin-demo-form>
          <div class="admin-form-grid">
            <label class="admin-field" for="itinerary-title">Package name
              <input id="itinerary-title" name="title" type="text" placeholder="A journey through Mondstadt" required>
            </label>
            <label class="admin-field" for="itinerary-nation">Destination
              <select id="itinerary-nation" name="nation" required>
                <option value="">Choose a nation</option>
                <option>Mondstadt</option><option>Liyue</option><option>Inazuma</option>
                <option>Sumeru</option><option>Fontaine</option><option>Natlan</option><option>Snezhnaya</option>
              </select>
            </label>
            <label class="admin-field" for="itinerary-days">Number of days
              <input id="itinerary-days" name="days" type="number" min="1" max="30" placeholder="5" required>
            </label>
            <label class="admin-field" for="itinerary-price">Starting price (₱ per person)
              <input id="itinerary-price" name="price" type="number" min="0" step="100" placeholder="12500" required>
            </label>
            <label class="admin-field admin-field--wide" for="itinerary-description">Package description
              <textarea id="itinerary-description" name="description" placeholder="Describe the trip highlights..." required></textarea>
            </label>
          </div>
          <div class="admin-form-actions">
            <button class="admin-submit" type="submit">Save itinerary</button>
            <p class="admin-form-status" role="status" aria-live="polite" data-admin-status hidden></p>
          </div>
        </form>
        </section>

      {{-- Inquiry inbox and reply composer. --}}
      <section class="admin-panel" id="admin-panel-inquiries" role="tabpanel" aria-labelledby="admin-tab-inquiries" data-admin-panel="inquiries" hidden>
        <h2 class="admin-panel__heading">Inquiries</h2>
        <p class="admin-panel__intro">Review contact messages and prepare a reply.</p>
        @if (session('inquiry_status'))
          <p class="admin-inbox__flash admin-inbox__flash--ok" role="status">{{ session('inquiry_status') }}</p>
        @endif
        @if (session('inquiry_error'))
          <p class="admin-inbox__flash admin-inbox__flash--err" role="alert">{{ session('inquiry_error') }}</p>
        @endif
        @php
          $filtering = $filters['q'] !== '' || $filters['status'] !== '' || $filters['subject'] !== '';
        @endphp
        <div class="admin-inquiry-layout">
          {{-- Messages sent through the home page contact form (FR-31). Click one to reply to it (FR-43). --}}
          <div class="admin-card admin-inbox">
            <h3 class="admin-chart-card__heading">Inbox</h3>
            <p class="admin-chart-card__caption">
              @if ($filtering){{ $inquiries->total() }} of {{ $inquiryTotal }} messages match @else{{ $inquiryTotal }} {{ $inquiryTotal === 1 ? 'message' : 'messages' }} @endif
              · {{ $openCount }} unanswered{!! $overdueCount > 0 ? ', <strong class="admin-inbox__overdue-note">'.e($overdueCount).' overdue</strong>' : '' !!}
            </p>

            <form class="admin-inbox__filters" method="GET" action="{{ route('admin.dashboard') }}" role="search">
              <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search name, email or message" aria-label="Search messages" maxlength="100">
              <select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="open" @selected($filters['status'] === 'open')>Unanswered</option>
                <option value="overdue" @selected($filters['status'] === 'overdue')>Overdue</option>
                <option value="pending" @selected($filters['status'] === 'pending')>Pending</option>
                <option value="in progress" @selected($filters['status'] === 'in progress')>In progress</option>
                <option value="resolved" @selected($filters['status'] === 'resolved')>Resolved</option>
              </select>
              <select name="subject" aria-label="Filter by subject">
                <option value="">All subjects</option>
                @foreach ($subjects as $subjectName)
                  <option value="{{ $subjectName }}" @selected($filters['subject'] === $subjectName)>{{ $subjectName }}</option>
                @endforeach
              </select>
              <button type="submit" class="admin-submit admin-submit--small">Filter</button>
              @if ($filtering)
                <a class="admin-inbox__clear" href="{{ route('admin.dashboard', ['tab' => 'inquiries']) }}">Clear</a>
              @endif
            </form>

            @forelse ($inquiries as $inquiry)
              <details class="admin-inbox__item" data-inquiry
                       data-inquiry-id="{{ $inquiry->id }}"
                       data-name="{{ $inquiry->name }}"
                       data-email="{{ $inquiry->email }}"
                       data-reply-subject="{{ $inquiry->replySubject() }}"
                       data-reply-url="{{ route('admin.inquiries.reply', $inquiry) }}">
                <summary>
                  <span class="admin-inbox__from">{{ $inquiry->name }}</span>
                  <span class="admin-inbox__subject">{{ $inquiry->subject }}</span>
                  <span class="admin-inbox__flags">
                    @if (in_array($inquiry->id, $overdueIds, true))<span class="admin-inbox__overdue">Overdue</span>@endif
                    <span class="admin-inbox__status admin-inbox__status--{{ $inquiry->statusSlug() }}">{{ ucfirst($inquiry->status) }}</span>
                  </span>
                  <time class="admin-inbox__time" datetime="{{ $inquiry->created_at->toIso8601String() }}">{{ $inquiry->created_at->timezone(config('agency.timezone'))->format('M j, Y g:i A') }}</time>
                </summary>
                <p class="admin-inbox__meta"><a href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a></p>
                <p class="admin-inbox__message">{{ $inquiry->message }}</p>

                @if ($inquiry->replies->isNotEmpty())
                  <div class="admin-inbox__history">
                    <h4 class="admin-inbox__history-title">Replies</h4>
                    @foreach ($inquiry->replies as $reply)
                      <article class="admin-inbox__reply">
                        <p class="admin-inbox__reply-meta">{{ $reply->sent_at->timezone(config('agency.timezone'))->format('M j, Y g:i A') }} · {{ $reply->user?->name ?? 'Admin' }}</p>
                        <p class="admin-inbox__message">{{ $reply->body }}</p>
                      </article>
                    @endforeach
                  </div>
                @endif

                <form class="admin-inbox__status-form" method="POST" action="{{ route('admin.inquiries.status', $inquiry) }}">
                  @csrf
                  @method('PATCH')
                  <label for="status-{{ $inquiry->id }}">Status</label>
                  <select id="status-{{ $inquiry->id }}" name="status">
                    @foreach (\App\Models\Inquiry::STATUSES as $statusOption)
                      <option value="{{ $statusOption }}" @selected($inquiry->status === $statusOption)>{{ ucfirst($statusOption) }}</option>
                    @endforeach
                  </select>
                  <button type="submit" class="admin-inbox__status-btn">Update</button>
                </form>
              </details>
            @empty
              <p class="admin-empty">
                @if ($filtering)No messages match these filters.@else No messages yet. Messages sent from the contact form appear here.@endif
              </p>
            @endforelse

            @if ($inquiries->hasPages())
              <nav class="admin-pager" aria-label="Inbox pages">
                @if ($inquiries->onFirstPage())
                  <span class="admin-pager__btn" aria-disabled="true">Previous</span>
                @else
                  <a class="admin-pager__btn" href="{{ $inquiries->previousPageUrl() }}">Previous</a>
                @endif
                <span>Page {{ $inquiries->currentPage() }} of {{ $inquiries->lastPage() }}</span>
                @if ($inquiries->hasMorePages())
                  <a class="admin-pager__btn" href="{{ $inquiries->nextPageUrl() }}">Next</a>
                @else
                  <span class="admin-pager__btn" aria-disabled="true">Next</span>
                @endif
              </nav>
            @endif
          </div>

          {{-- The recipient is locked and always comes from the picked message; the server ignores anything typed here. --}}
          <form class="admin-card admin-reply" method="POST" action="{{ route('admin.dashboard') }}" data-reply-form data-selected-id="{{ old('inquiry_id') }}">
            @csrf
            <input type="hidden" name="inquiry_id" value="{{ old('inquiry_id') }}">
            <p class="admin-note">Reply composer</p>
            <p class="admin-reply__target" data-reply-target aria-live="polite">Click a message in the inbox to reply to it.</p>
            <div class="admin-reply__quote" data-reply-quote hidden>
              <p class="admin-reply__quote-label">Their message</p>
              <p class="admin-inbox__message" data-reply-quote-text></p>
            </div>
            <fieldset class="admin-reply__fields" data-reply-fields disabled>
              <div class="admin-form-grid">
                <label class="admin-field admin-field--wide" for="inquiry-email">Recipient email
                  <input id="inquiry-email" type="email" placeholder="Filled in when you pick a message" readonly>
                </label>
                <label class="admin-field admin-field--wide" for="inquiry-subject">Subject
                  <input id="inquiry-subject" name="subject" type="text" maxlength="150" value="{{ old('subject') }}" placeholder="Re: Your travel inquiry" required>
                  @error('subject')<small class="admin-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="admin-field admin-field--wide" for="inquiry-reply">Reply message
                  <textarea id="inquiry-reply" name="body" maxlength="5000" placeholder="Write a reply..." required>{{ old('body') }}</textarea>
                  @error('body')<small class="admin-field-error">{{ $message }}</small>@enderror
                </label>
              </div>
              <div class="admin-form-actions">
                <button class="admin-submit" type="submit">Send reply</button>
              </div>
            </fieldset>
          </form>
        </div>
        </section>

      {{-- Customer search and table preview. --}}
      <section class="admin-panel" id="admin-panel-customers" role="tabpanel" aria-labelledby="admin-tab-customers" data-admin-panel="customers" hidden>
        <h2 class="admin-panel__heading">Customers</h2>
        <p class="admin-panel__intro">Find a registered account. Customer details are view-only.</p>
        <div class="admin-card">
          <form class="admin-form-grid" data-admin-demo-form>
            <label class="admin-field" for="customer-search">Name or email
              <input id="customer-search" name="search" type="search" placeholder="Search customers">
            </label>
            <label class="admin-field" for="customer-role">Account type
              <select id="customer-role" name="role">
                <option value="">All account types</option>
                <option value="customer">Customer</option>
                <option value="admin">Administrator</option>
              </select>
            </label>
            <div class="admin-form-actions admin-field--wide">
              <button class="admin-submit" type="submit">Search customers</button>
              <p class="admin-form-status" role="status" aria-live="polite" data-admin-status hidden></p>
            </div>
          </form>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Name</th><th>Email</th><th>Account type</th><th>Joined</th></tr></thead>
              <tbody><tr><td class="admin-empty" colspan="4">Customer records are coming soon.</td></tr></tbody>
            </table>
          </div>
        </div>
        </section>
      </div>
    </div>
  </div>
</section>

<script src="{{ $versioned('js/admin.js') }}" defer></script>
@endsection
