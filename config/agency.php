<?php

/*
|--------------------------------------------------------------------------
| Agency settings
|--------------------------------------------------------------------------
| Business facts that are not framework settings. The site stores times in UTC
| (config/app.php) but the agency works on Manila time, so every "what day is it"
| decision (the booking calendar, overdue inquiries) uses the timezone below.
*/

return [

    // The desk mailbox: shown on the site, used as Reply-To on every email the admin sends.
    'desk_email' => env('DESK_EMAIL', 'desk@teyvattravel.co'),

    // Optional instructions supplied by the agency for payments at the desk.
    'desk_payment_instructions' => env('DESK_PAYMENT_INSTRUCTIONS'),

    // Timezone of the agency. Changing it does not move stored timestamps.
    'timezone' => env('AGENCY_TIMEZONE', 'Asia/Manila'),

    // How many digits a traveller's phone number must have (spaces, dashes and a + do not count).
    // 11 to 12 fits Philippine mobile numbers: 0917 123 4567 (11) and +63 917 123 4567 (12).
    // Landline numbers with an area code have 9 to 10 digits, so they would be refused.
    'phone_digits' => [
        'min' => (int) env('PHONE_MIN_DIGITS', 11),
        'max' => (int) env('PHONE_MAX_DIGITS', 12),
    ],

];
