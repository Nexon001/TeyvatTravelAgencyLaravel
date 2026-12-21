{{-- Plain-text email: {!! !!} is used on purpose so apostrophes and ampersands are not turned into HTML codes. --}}
Hello {!! $booking->name !!},

Thank you for booking with Teyvat Travel Services. One last step: open this link to confirm that this email address is yours.

{!! $confirmUrl !!}

We are holding your dates until {!! $holdUntil !!} (Manila time). After that they are released for other travellers, and you can simply book again.
@if ($booking->is_custom)

Because you asked for a custom route, our team will review it after you confirm and contact you with the details.
@endif

Your booking
  Reference:    {!! $booking->reference !!}
  Destination:  {!! $nationName !!} - {!! $booking->itinerary_title ?? 'Custom route' !!}
  Check-in:     {!! \Carbon\Carbon::parse($booking->check_in)->format('F j, Y') !!}
  Check-out:    {!! \Carbon\Carbon::parse($booking->check_out)->format('F j, Y') !!}

If you did not make this booking, you can ignore this email. Nothing will be booked and we will not use your address again.

--
Teyvat Travel Services
The Director's desk
{!! config('agency.desk_email') !!}
