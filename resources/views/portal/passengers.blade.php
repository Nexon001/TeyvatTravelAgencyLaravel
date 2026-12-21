@extends('portal.layout')
@section('title', 'Passenger records')
@section('heading', 'Passengers for '.$booking->reference)

@section('panel')
  <p>{{ $booking->itinerary_title ?? 'Custom route' }}, {{ $date($booking->check_in) }}. Add up to {{ $booking->travelers }}, and leave a row blank if you don’t know the name yet. See our <a href="{{ route('privacy') }}">Privacy Notice</a> before adding other people’s details.</p>
  @if ($errors->any())
    <p class="account-error" role="alert">{{ $errors->first() }}</p>
  @endif
  <form class="account-form" method="POST" action="{{ route('portal.passengers.update', $booking) }}">
    @csrf
    @method('PUT')
    @for ($i = 0; $i < $booking->travelers; $i++)
      <fieldset class="portal-person" @disabled(! $editable)>
        <legend>Traveller {{ $i + 1 }}</legend>
        @foreach (['first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'Email', 'phone' => 'Phone'] as $field => $label)
          <label>{{ $label }}
            <input name="passengers[{{ $i }}][{{ $field }}]" type="{{ $field === 'email' ? 'email' : 'text' }}" maxlength="{{ $field === 'phone' ? 40 : 100 }}" value="{{ old("passengers.$i.$field", $passengers[$i]->{$field} ?? '') }}">
          </label>
        @endforeach
      </fieldset>
    @endfor
    @if ($editable)
      <div class="account-card__actions"><button class="btn btn-gold" type="submit">Save passengers</button></div>
    @else
      <p class="account-hint">These records can no longer be changed online.</p>
    @endif
  </form>
@endsection
