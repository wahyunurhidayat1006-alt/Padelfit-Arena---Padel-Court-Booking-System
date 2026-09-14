<?php

return [
    'venue_name' => env('PADELFIT_VENUE_NAME', 'PadelFit Arena'),
    'tagline' => 'Premium International Standard Padel Club & Academy',
    'address' => env('PADELFIT_ADDRESS', 'Jl. Sunset Avenue No. 88, Sport Hub Center, Jakarta Selatan 12430'),
    'google_maps_url' => env('PADELFIT_MAPS_URL', 'https://maps.google.com/?q=PadelFit+Arena+Jakarta'),
    'whatsapp_admin' => env('WHATSAPP_ADMIN_NUMBER', '6281234567890'),
    'email' => env('PADELFIT_EMAIL', 'info@padelfit.id'),
    'instagram' => env('PADELFIT_INSTAGRAM', '@padelfit.arena'),
    'operating_hours' => [
        'open' => '07:00',
        'close' => '21:00',
        'display' => '07:00 — 21:00 WIB',
    ],
    'bank_account' => [
        'bank' => 'Bank Central Asia (BCA)',
        'account_number' => '8820-9981-221',
        'account_name' => 'PT PadelFit Arena Indonesia',
    ],
    'dp_percentage' => 50,
    'slot_hold_minutes' => 10,
];