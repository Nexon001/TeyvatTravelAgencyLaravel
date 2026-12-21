<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking Queue</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <a href="{{ route('admin.dashboard') }}">Back to dashboard</a>
    <a href="{{ route('admin.packages') }}">Manage packages</a>
    <h1>Booking Queue</h1>
    @if (session('status'))<p>{{ session('status') }}</p>@endif

    <div class="kpis">
        @foreach ($metrics as $label => $value)
            <div>{{ $label }}<b>{{ $value }}</b></div>
        @endforeach
    </div>

    <form method="get">
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, name or email">
        <select name="status">
            <option value="">All statuses</option>
            @foreach (['pending', 'confirmed', 'cancelled'] as $s)
                <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <button>Filter</button>
    </form>

    <div class="wrap"><table>
        <tr><th>Reference</th><th>Name</th><th>Dates</th><th>Status</th><th>Actions</th></tr>
        @forelse ($bookings as $booking)
            <tr>
                <td>{{ $booking->reference }}</td>
                <td>{{ $booking->name }}<br>{{ $booking->email }}</td>
                <td>{{ $booking->check_in }} to {{ $booking->check_out }}</td>
                <td>{{ $booking->status }}<br><a href="{{ route('admin.passengers', $booking->id) }}">Passengers</a></td>
                <td>
                    @foreach (['confirmed' => 'Confirm', 'cancelled' => 'Cancel'] as $value => $text)
                        @if ($booking->status !== 'cancelled' && $booking->status !== $value)
                            <form method="post" action="{{ route('admin.bookings.update', $booking->id) }}">
                                @csrf @method('PATCH')
                                <button name="status" value="{{ $value }}">{{ $text }}</button>
                            </form>
                        @endif
                    @endforeach
                </td>
            </tr>
        @empty
            <tr><td colspan="5">No bookings found.</td></tr>
        @endforelse
    </table></div>
    {{ $bookings->links('account.pagination') }}
</body>
</html>
