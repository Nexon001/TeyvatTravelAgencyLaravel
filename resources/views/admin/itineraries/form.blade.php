@extends('layouts.app')

@section('title', $creating ? 'Add an itinerary' : 'Edit itinerary')
@section('description', 'Administration area.')
@section('body-class', 'chapter-profile')

@php
    $versioned = fn (string $path) => asset($path).(file_exists(public_path($path)) ? '?v='.filemtime(public_path($path)) : '');
    // Unticked checkboxes are not sent, so after a failed save the saved value must not come back.
    $isActive = $errors->any() ? (bool) old('is_active') : (bool) $itinerary->is_active;
    $isSignature = $errors->any() ? (bool) old('is_signature') : (bool) $itinerary->is_signature;
@endphp

@push('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="{{ $versioned('css/account.css') }}">
<link rel="stylesheet" href="{{ $versioned('css/admin-pages.css') }}">
@endpush

@section('content')
<section class="section account-page">
  <div class="container">
    <div class="account-card account-card--wide">
      <a class="ap-back" href="{{ route('admin.dashboard', ['tab' => 'itineraries']) }}">&larr; Back to itineraries</a>

      <div class="ap-head">
        <h1>{{ $creating ? 'Add an itinerary' : 'Edit '.$itinerary->title }}</h1>
      </div>

      @if ($errors->any())
        <p class="account-error" role="alert">Please fix the highlighted fields and save again.</p>
      @endif

      <form class="ap-form" method="POST" enctype="multipart/form-data"
            action="{{ $creating ? route('admin.itineraries.store') : route('admin.itineraries.update', $itinerary) }}">
        @csrf
        @unless ($creating)
          @method('PUT')
        @endunless

        @if ($creating)
          <label for="it-nation">Nation
            <select id="it-nation" name="nation" required>
              <option value="">Choose a nation</option>
              @foreach ($nations as $slug => $name)
                <option value="{{ $slug }}" @selected(old('nation') === $slug)>{{ $name }}</option>
              @endforeach
            </select>
            @error('nation')<span class="field-error">{{ $message }}</span>@enderror
          </label>
        @else
          <label>Nation
            <input type="text" value="{{ $nations[$itinerary->nation] ?? $itinerary->nation }}" disabled>
          </label>
        @endif

        <label for="it-title">Title
          <input id="it-title" name="title" type="text" maxlength="150" value="{{ old('title', $itinerary->title) }}" required>
          @error('title')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label for="it-days">Number of days
          <input id="it-days" name="days" type="number" min="1" max="14" value="{{ old('days', $itinerary->days) }}" required>
          @error('days')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label for="it-price">Price per person (&#8369;)
          <input id="it-price" name="price" type="number" min="0" max="1000000" step="1" value="{{ old('price', $itinerary->price) }}" required>
          @error('price')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label for="it-seats">Seats on each new departure
          <input id="it-seats" name="seats" type="number" min="1" max="200" value="{{ old('seats', $itinerary->seats) }}" required>
          @error('seats')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label for="it-min">Minimum travellers for a departure to run
          <input id="it-min" name="min_travelers" type="number" min="1" max="200" value="{{ old('min_travelers', $itinerary->min_travelers) }}" required>
          @error('min_travelers')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label class="ap-wide" for="it-tags">Tags (shown under the title, for example "Sightseeing • Culture")
          <input id="it-tags" name="tags" type="text" maxlength="150" value="{{ old('tags', $itinerary->tags) }}">
          @error('tags')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label class="ap-wide" for="it-description">Description
          <textarea id="it-description" name="description" maxlength="2000">{{ old('description', $itinerary->description) }}</textarea>
          @error('description')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label class="ap-wide" for="it-stops">Stops (one per line, up to 12)
          <textarea id="it-stops" name="stops" maxlength="2000">{{ old('stops', implode("\n", $itinerary->stops ?? [])) }}</textarea>
          @error('stops')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <label for="it-order">Position among this nation's itineraries
          <input id="it-order" name="sort_order" type="number" min="0" max="999" value="{{ old('sort_order', $creating ? '' : $itinerary->sort_order) }}" placeholder="Last">
          @error('sort_order')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <div>
          <label class="ap-check" for="it-active">
            <input id="it-active" name="is_active" type="checkbox" value="1" @checked($isActive)> On sale (visible and bookable)
          </label>
          <label class="ap-check" for="it-signature">
            <input id="it-signature" name="is_signature" type="checkbox" value="1" @checked($isSignature)> Signature itinerary
          </label>
        </div>

        <div class="ap-wide">
          <label for="it-image">Photo (JPG, PNG or WebP, at least 800 x 450, up to 2 MB)
            <input id="it-image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
            @error('image')<span class="field-error">{{ $message }}</span>@enderror
          </label>
          @if (! $creating && $itinerary->image)
            <p class="account-card__note">Current photo:</p>
            <img class="ap-preview" src="{{ asset($itinerary->image) }}" alt="Current photo of {{ $itinerary->title }}">
          @endif
        </div>

        <div class="ap-wide account-card__actions">
          <button class="btn btn-gold" type="submit">{{ $creating ? 'Add itinerary' : 'Save changes' }}</button>
          <a href="{{ route('admin.dashboard', ['tab' => 'itineraries']) }}">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
