<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Notification Address
    |--------------------------------------------------------------------------
    |
    | New order requests and website enquiries are emailed to this address.
    |
    */

    'notify_email' => env('SHOP_NOTIFY_EMAIL', 'info@applebath.com'),

    /*
    |--------------------------------------------------------------------------
    | Installation Days
    |--------------------------------------------------------------------------
    |
    | Checkout offers installation days starting this many days from today,
    | skipping Sundays and the holidays listed below (Y-m-d, Asia/Kolkata).
    |
    */

    'timezone' => 'Asia/Kolkata',

    'installation_lead_days' => 7,

    'installation_day_choices' => 6,

    'holidays' => [
        '2026-12-25',
        '2027-01-26',
        '2027-08-15',
        '2027-10-02',
    ],

];
