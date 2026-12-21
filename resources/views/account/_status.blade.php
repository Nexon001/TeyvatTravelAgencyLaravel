{{-- A booking's status as a small label. Needs $booking. --}}
@php
    $tone = match (true) {
        $booking->status === 'cancelled' => 'cancelled',
        $booking->isFinished() => 'done',
        $booking->status === 'pending' => 'pending',
        default => 'confirmed',
    };
@endphp
<span class="acct-status acct-status--{{ $tone }}">{{ $booking->statusLabel() }}</span>
