{{-- Plain-text email: {!! !!} is used on purpose so apostrophes and ampersands are not turned into HTML codes. --}}
Hello {!! $booking->name !!},

Thank you for booking with Teyvat Travel Services. One last step: open this link to confirm that this email address is yours.

{!! $confirmUrl !!}

We are holding your dates until {!! $holdUntil !!} (Manila time). After that they are released for other travellers, and you can simply book again.

After you confirm your email, bookings with plenty of seats are confirmed automatically. Nearly full departures and custom routes are reviewed by the Director. We will email you when your booking is confirmed.
@if ($booking->is_custom)

Because you asked for a custom route, our team will also plan it with you and send a quote.
@endif

Your booking
  Reference:    {!! $booking->reference !!}
  Destination:  {!! $nationName !!} - {!! $booking->itinerary_title ?? 'Custom route' !!}
  Check-in:     {!! \Carbon\Carbon::parse($booking->check_in)->format('F j, Y') !!}
  Check-out:    {!! \Carbon\Carbon::parse($booking->check_out)->format('F j, Y') !!}
  Travellers:   {!! $booking->travelers !!}
@if ($booking->total_price !== null)
  Total:        PHP {!! number_format($booking->total_price) !!} ({!! $booking->travelers !!} x PHP {!! number_format($booking->unit_price) !!})
@endif

If you did not make this booking, you can ignore this email. Nothing will be booked and we will not use your address again.

--
Teyvat Travel Services
The Director's desk
{!! config('agency.desk_email') !!}
