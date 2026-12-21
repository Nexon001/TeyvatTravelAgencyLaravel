@extends('layouts.app')

@section('title', 'Forgot your password?')
@section('description', 'Reset the password of your Teyvat Travel Services account.')
@section('body-class', 'chapter-profile')

@php
    $versioned = fn (string $path) => asset($path).(file_exists(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
@endphp

@push('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="{{ $versioned('css/account.css') }}">
@endpush

@section('content')
<section class="section account-page">
  <div class="container">
    <div class="account-card">
      <span class="eyebrow">Your account</span>
      <h1>Forgot your password?</h1>
      <p>Enter the email address of your account. If it has one, we will email you a link to choose a new password.</p>

      @if (session('password_status'))
        <p class="account-status" role="status">{{ session('password_status') }}</p>
      @endif

      <form class="account-form" method="POST" action="{{ route('password.email') }}">
        @csrf
        <label>
          Email address
          <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255"
                 placeholder="you@example.com" required autofocus @error('email') aria-invalid="true" @enderror>
          @error('email')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        {{-- Honeypot: people never see this field; bots fill it in. --}}
        <input class="account-hp" type="text" name="hp_website" tabindex="-1" autocomplete="off" aria-hidden="true">

        <div class="account-card__actions">
          <button class="btn btn-gold" type="submit">Email me a reset link</button>
          <a href="{{ route('home', ['auth' => 'login']) }}">Back to log in</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
