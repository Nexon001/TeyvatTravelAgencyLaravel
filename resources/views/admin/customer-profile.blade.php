@extends('layouts.app')

@section('title', 'Customer contact')
@push('head')
<link rel="stylesheet" href="{{ asset('css/account.css') }}?v={{ filemtime(public_path('css/account.css')) }}">
@endpush
@section('content')
<section class="section account-page">
  <div class="container">
    <div class="account-card">
      <span class="eyebrow">Administration</span>
      <h1>Customer contact</h1>
      <p>{{ $user->email }}</p>
      <form method="POST" action="{{ route('admin.customers.profile.update', $user) }}" class="account-form">
        @csrf
        @method('PUT')
        <label>First name <input name="first_name" maxlength="120" required value="{{ old('first_name', $profile?->first_name ?? $parts[0]) }}"></label>
        @error('first_name')<span class="field-error">{{ $message }}</span>@enderror
        <label>Last name <input name="last_name" maxlength="120" value="{{ old('last_name', $profile?->last_name ?? ($parts[1] ?? '')) }}"></label>
        @error('last_name')<span class="field-error">{{ $message }}</span>@enderror
        <label>Phone <input name="phone" type="tel" maxlength="40" value="{{ old('phone', $profile?->phone) }}"></label>
        @error('phone')<span class="field-error">{{ $message }}</span>@enderror
        <div class="account-card__actions">
          <button class="btn btn-gold" type="submit">Save contact</button>
          <a class="btn btn-outline" href="{{ route('admin.dashboard', ['tab' => 'customers']) }}">Back to customers</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
