@extends($admin ? 'portal.plain' : 'account.layout')

@section('title', 'Passengers')
@section('description', 'Passenger records.')

@section('account-content')
@php($prefix = $admin ? 'admin' : 'account')
<a href="{{ route($admin ? 'admin.bookings' : 'account.packages') }}">Back</a>
<h1>Passengers for {{ $booking->reference }}</h1>
@if (session('status'))<p>{{ session('status') }}</p>@endif
@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
@foreach ([null, ...$passengers] as $p)
    <form method="post" action="{{ $p ? route($prefix.'.passengers.update', [$booking->id, $p->id]) : route($prefix.'.passengers.store', $booking->id) }}">
        @csrf @if ($p) @method('PUT') @endif
        <input name="full_name" value="{{ $p?->full_name }}" placeholder="Full name" required maxlength="150">
        <input type="date" name="birth_date" value="{{ $p?->birth_date }}">
        <input name="nationality" value="{{ $p?->nationality }}" placeholder="Nationality" maxlength="80">
        <button>{{ $p ? 'Update' : 'Add' }}</button>
    </form>
    @if ($p && $admin)
        <form method="post" action="{{ route('admin.passengers.destroy', [$booking->id, $p->id]) }}">@csrf @method('DELETE')<button>Delete</button></form>
    @endif
@endforeach
@endsection
