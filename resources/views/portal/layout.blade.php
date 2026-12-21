@extends('layouts.app')

@section('description', 'Your Teyvat Travel Services account.')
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
    <div class="account-card account-card--wide">
      @include('portal.tabs')
      <h1>@yield('heading')</h1>
      @if (session('portal_status'))
        <p class="account-status" role="status">{{ session('portal_status') }}</p>
      @endif
      @yield('panel')
    </div>
  </div>
</section>
@endsection
