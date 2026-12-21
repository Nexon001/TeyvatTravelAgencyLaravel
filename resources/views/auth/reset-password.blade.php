@extends('layouts.app')

@section('title', 'Choose a new password')
@section('description', 'Choose a new password for your Teyvat Travel Services account.')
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
      <h1>Choose a new password</h1>

      <form class="account-form" method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label>
          Email address
          <input type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" maxlength="255" required
                 @error('email') aria-invalid="true" @enderror>
          @error('email')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label>
          New password
          <input type="password" name="password" autocomplete="new-password" minlength="10" maxlength="255" required autofocus
                 @error('password') aria-invalid="true" @enderror>
          <span class="account-hint">At least 10 characters, with capital and small letters and a number.</span>
          @error('password')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label>
          Confirm new password
          <input type="password" name="password_confirmation" autocomplete="new-password" minlength="10" maxlength="255" required>
        </label>

        <div class="account-card__actions">
          <button class="btn btn-gold" type="submit">Save new password</button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
