<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tour Packages</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <a href="{{ route('admin.bookings') }}">Booking queue</a>
    <h1>Tour Packages</h1>
    @if (session('status'))<p>{{ session('status') }}</p>@endif
    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach

    @foreach ([null, ...$packages] as $p)
        <fieldset>
            <legend>{{ $p ? $p->title.' ('.$p->slots_left.' slots left)' : 'New package' }}</legend>
            <form method="post" action="{{ $p ? route('admin.packages.update', $p->id) : route('admin.packages.store') }}">
                @csrf
                @if ($p) @method('PUT') @endif
                <label>Title <input name="title" value="{{ $p?->title }}" required maxlength="160"></label>
                <label>Days <input type="number" name="days" value="{{ $p?->days }}" required min="1"></label>
                <label>Price <input type="number" step="0.01" name="price" value="{{ $p?->price }}" required min="0"></label>
                <label>Slots <input type="number" name="total_slots" value="{{ $p?->total_slots }}" required min="0"></label>
                <label><input type="checkbox" name="is_active" value="1" @checked($p?->is_active ?? true)> Active</label>
                <button>Save</button>
            </form>
            @if ($p)
                <form method="post" action="{{ route('admin.packages.destroy', $p->id) }}">
                    @csrf @method('DELETE')
                    <button>Delete</button>
                </form>
            @endif
        </fieldset>
    @endforeach
</body>
</html>
