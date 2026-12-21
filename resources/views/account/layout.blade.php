@extends('layouts.app')

@section('body-class', 'chapter-profile')

@php
    $versioned = fn (string $path) => asset($path).(file_exists(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
    $navItems = [
        ['account.dashboard', 'Overview', ['account.dashboard']],
        ['account.packages', 'Packages and invoices', ['account.packages', 'account.passengers']],
        ['account.bookings', 'My bookings', ['account.bookings', 'account.bookings.show']],
        ['account.profile', 'Profile and password', ['account.profile']],
    ];
@endphp

@push('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="{{ $versioned('css/account.css') }}">
@endpush

@section('content')
<section class="acct-page">
  <div class="container">
    <header class="acct-header">
      <h1 class="acct-title">Welcome back, {{ auth()->user()->customer?->first_name ?? auth()->user()->name }}</h1>
      <p class="acct-lede">Your trips with Teyvat Travel Services, in one place.</p>
    </header>

    <div class="acct-shell">
      <nav class="acct-nav" aria-label="Your account">
        <ul>
          @foreach ($navItems as [$route, $label, $active])
            <li><a href="{{ route($route) }}" @if (request()->routeIs(...$active)) aria-current="page" @endif>{{ $label }}</a></li>
          @endforeach
        </ul>
        <a class="btn btn-gold btn-pill btn-sm acct-nav__book" href="{{ route('booking') }}">Plan a new stay</a>
      </nav>

      <main class="acct-main" id="account-main" tabindex="-1">
        @if (session('account_status'))
          <p class="acct-flash acct-flash--ok" role="status">{{ session('account_status') }}</p>
        @endif
        @if (session('account_error'))
          <p class="acct-flash acct-flash--err" role="alert">{{ session('account_error') }}</p>
        @endif

        @yield('account-content')
      </main>
    </div>
  </div>
</section>
@endsection
