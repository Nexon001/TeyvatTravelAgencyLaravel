@extends('layouts.app')

@section('title', 'Confirm your email address')
@section('description', 'Confirm the email address of your Teyvat Travel Services account.')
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
      <h1>Confirm your email address</h1>
      <p>We sent a link to <strong>{{ auth()->user()->email }}</strong>. Open it to see your bookings. This makes sure bookings made with your address can only be seen by you.</p>

      @if (session('verification_status'))
        <p class="account-status" role="status">{{ session('verification_status') }}</p>
      @endif

      <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <div class="account-card__actions">
          <button class="btn btn-gold" type="submit">Send the link again</button>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
