<?php

/*
|--------------------------------------------------------------------------
| Booking settings
|--------------------------------------------------------------------------
| Packages are booked on a departure: a scheduled run of an itinerary with a number of seats.
| A booking takes one seat per traveller. Custom routes are requests for the Director to plan; they take no seats.
*/

return [

    // Payment is due this many days before check-in (shown on invoices and the customer dashboard).
    'payment_due_days_before' => 14,
    // School presentations can enable the simulated checkout locally.
    'demo_payments' => env('DEMO_PAYMENTS_ENABLED', false),

    // Defaults offered for a new departure (the Director can change them per itinerary and per departure).
    'default_seats' => (int) env('BOOKING_DEFAULT_SEATS', 10),
    'default_min_travelers' => (int) env('BOOKING_DEFAULT_MIN_TRAVELERS', 2),
    'default_cutoff_days' => (int) env('BOOKING_DEFAULT_CUTOFF_DAYS', 7),

    // Most travellers one booking may hold (also limited by the seats left).
    'max_travelers_per_booking' => (int) env('BOOKING_MAX_TRAVELERS', 10),

    // At or below this many remaining seats, the Director reviews new bookings.
    'low_seats_threshold' => (int) env('BOOKING_LOW_SEATS_THRESHOLD', 3),

    // Custom routes (planned by the desk): how long a stay can be, and how far ahead its start date can be.
    'min_days' => 2,
    'max_custom_days' => (int) env('BOOKING_MAX_CUSTOM_DAYS', 14),
    'lead_days' => 1,
    'horizon_months' => 12,

    // Most upcoming bookings one email address may hold at once.
    'max_upcoming_per_email' => (int) env('BOOKING_MAX_PER_EMAIL', 3),

    // A new booking holds its seats this long while the traveller opens the link emailed to them.
    // After that they are released. Shorter means fake bookings free the seats sooner.
    'confirm_within_hours' => (int) env('BOOKING_CONFIRM_HOURS', 3),

    // New bookings one connection (IP address) may make per day. Real travellers rarely need more than one.
    'max_per_ip_per_day' => (int) env('BOOKING_MAX_PER_IP_PER_DAY', 5),

    // A customer may ask to cancel until this many days before check-in (1 = until the day before).
    'cancellation_request_days_before' => (int) env('BOOKING_CANCEL_REQUEST_DAYS', 1),

];
