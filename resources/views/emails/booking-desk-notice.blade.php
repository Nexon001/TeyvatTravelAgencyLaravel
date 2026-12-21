{{-- Plain-text email: {!! !!} on purpose, so names with apostrophes are not turned into HTML codes. --}}
{!! $headline !!}

  Reference:   {!! $booking->reference !!}
  Traveller:   {!! $booking->name !!} <{!! $booking->email !!}> {!! $booking->phone !!}
  Trip:        {!! $booking->itinerary_title ?? 'Custom route' !!}
  Dates:       {!! \Carbon\Carbon::parse($booking->check_in)->format('F j, Y') !!} to {!! \Carbon\Carbon::parse($booking->check_out)->format('F j, Y') !!}
  Travellers:  {!! $booking->travelers !!}
@if ($booking->total_price !== null)
  Total:       PHP {!! number_format($booking->total_price) !!}
@endif
  Status:      {!! $booking->statusLabel() !!}
@if ($booking->cancellation_reason)

Reason given for the cancellation:
{!! $booking->cancellation_reason !!}
@endif

Reply to this email to answer the traveller.
