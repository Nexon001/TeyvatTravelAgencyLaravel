{{-- Plain-text email: {!! !!} on purpose, so names with apostrophes are not turned into HTML codes. --}}
Hello {!! $booking->name !!},

@switch($kind)
@case('quote_ready')
The desk has prepared a quote for your custom journey. The total is shown below. Your booking status is {{ $booking->statusLabel() }}.
@break
@case('customer_cancelled')
Your booking has been cancelled as requested. Your seats have been released.
@break
@case('auto_confirmed')
Your booking is confirmed. Your seats are reserved.
@break
@case('confirmed')
Good news: the Director has confirmed your booking. Your seats are reserved.
@break
@case('cancellation_approved')
The Director approved your request to cancel this booking. It is now cancelled and your seats have been released.
@break
@case('cancellation_declined')
The Director could not approve your request to cancel this booking, so it stays as it was.
@break
@case('cancelled')
We are sorry: this booking has been cancelled by the Director.
@break
@case('rescheduled')
Your booking has been moved to another departure. Please check the new dates below.
@break
@endswitch
@if ($note)

A note from the Director:
{!! $note !!}
@endif

Your booking
  Reference:    {!! $booking->reference !!}
  Destination:  {!! $nationName !!} - {!! $booking->itinerary_title ?? 'Custom route' !!}
  Check-in:     {!! \Carbon\Carbon::parse($booking->check_in)->format('F j, Y') !!}
  Check-out:    {!! \Carbon\Carbon::parse($booking->check_out)->format('F j, Y') !!}
  Travellers:   {!! $booking->travelers !!}
@if ($booking->total_price !== null)
  Total:        PHP {!! number_format($booking->total_price) !!}
@endif

@if (in_array($kind, ['confirmed', 'auto_confirmed'], true) && ! $booking->paid_at)
Payment at the travel desk
{!! config('agency.desk_payment_instructions') ?: 'Contact '.config('agency.desk_email').' with your booking reference for payment instructions.' !!}

@endif
Questions? Reply to this email and the Director's desk will answer.

--
Teyvat Travel Services
The Director's desk
{!! config('agency.desk_email') !!}
