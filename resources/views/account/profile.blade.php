@extends('account.layout')

@section('title', 'Profile and password')
@section('description', 'Update your details and password.')

@section('account-content')
<h2 class="acct-h2">Profile and password</h2>

<div class="acct-columns">
  <section class="acct-panel" aria-labelledby="details-title">
    <h3 class="acct-h3" id="details-title">Your details</h3>
    <form method="POST" action="{{ route('account.profile.update') }}" novalidate>
      @csrf
      @method('PATCH')

      <label class="acct-field" for="profile-name">Full name
        <input id="profile-name" name="name" type="text" maxlength="100" autocomplete="name" value="{{ old('name', auth()->user()->name) }}" required @error('name') aria-invalid="true" aria-describedby="profile-name-err" @enderror>
      </label>
      @error('name')<p class="acct-error" id="profile-name-err" role="alert">{{ $message }}</p>@enderror

      <label class="acct-field" for="profile-phone">Phone
        <input id="profile-phone" name="phone" type="tel" maxlength="40" autocomplete="tel" inputmode="tel" value="{{ old('phone', $customer->phone) }}" @error('phone') aria-invalid="true" aria-describedby="profile-phone-err" @enderror>
      </label>
      @error('phone')<p class="acct-error" id="profile-phone-err" role="alert">{{ $message }}</p>@enderror

      <label class="acct-field" for="profile-email">Email (your login)
        <input id="profile-email" type="email" value="{{ auth()->user()->email }}" readonly aria-describedby="profile-email-hint">
      </label>
      <p class="acct-muted" id="profile-email-hint">To change your email, contact the desk.</p>

      <button type="submit" class="btn btn-gold btn-pill btn-sm">Save details</button>
    </form>
  </section>

  <section class="acct-panel" aria-labelledby="password-title">
    <h3 class="acct-h3" id="password-title">Change password</h3>
    @php $pw = $errors->getBag('password'); @endphp
    <form method="POST" action="{{ route('account.profile.password') }}" novalidate>
      @csrf
      @method('PUT')

      <label class="acct-field" for="pw-current">Current password
        <input id="pw-current" name="current_password" type="password" autocomplete="current-password" required @if ($pw->has('current_password')) aria-invalid="true" aria-describedby="pw-current-err" @endif>
      </label>
      @if ($pw->has('current_password'))<p class="acct-error" id="pw-current-err" role="alert">{{ $pw->first('current_password') }}</p>@endif

      <label class="acct-field" for="pw-new">New password
        <input id="pw-new" name="password" type="password" autocomplete="new-password" minlength="8" required @if ($pw->has('password')) aria-invalid="true" aria-describedby="pw-new-err" @endif>
      </label>
      @if ($pw->has('password'))<p class="acct-error" id="pw-new-err" role="alert">{{ $pw->first('password') }}</p>@endif
      <p class="acct-muted">At least 8 characters.</p>

      <label class="acct-field" for="pw-confirm">Repeat new password
        <input id="pw-confirm" name="password_confirmation" type="password" autocomplete="new-password" required>
      </label>

      <button type="submit" class="btn btn-gold btn-pill btn-sm">Change password</button>
    </form>
  </section>
</div>
@endsection
