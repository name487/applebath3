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

    'notify_email' => env('SHOP_NOTIFY_EMAIL', 'gmtdeveloper1@gmail.com'),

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

    /*
    |--------------------------------------------------------------------------
    | Product Shapes
    |--------------------------------------------------------------------------
    |
    | Bathtub shapes a product can have. A sub-category can match products by
    | shape, and the product listing can be filtered by shape.
    |
    */

    'shapes' => [
        'built-in' => 'Built-in',
        'corner' => 'Corner',
        'round' => 'Round',
        'free-standing' => 'Free Standing',
    ],

    /*
    |--------------------------------------------------------------------------
    | Product Series
    |--------------------------------------------------------------------------
    |
    | Option sets defined in public/js/config.js (window.PACKAGES). "prices"
    | names each position in a product's price list, so the admin panel can
    | say which price is which.
    |
    */

    'series' => [
        'a-series' => [
            'name' => 'A Series hydromassage (with panel)',
            'prices' => ['Plain bathtub', 'A1', 'A2', 'A3', 'A4'],
        ],
        'a-series-round' => [
            'name' => 'A Series hydromassage (round, no panel)',
            'prices' => ['Plain bathtub', 'A1', 'A2', 'A3', 'A4'],
        ],
        'oslo' => [
            'name' => 'Faucet option',
            'prices' => ['Without faucet', 'With faucet'],
        ],
        'steam-gen' => [
            'name' => 'Steam generator models',
            'prices' => ['4.5 kW', '6 kW', '9 kW', '12 kW', '15 kW', '18 kW'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Setting Defaults
    |--------------------------------------------------------------------------
    |
    | Used until the values are saved in the admin panel (Settings).
    |
    */

    'defaults' => [
        'site' => [
            'brand' => 'AVIVO',
            'company' => 'Apple Thermo Sanitation Pvt Ltd',
            'email' => 'gmtdeveloper1@gmail.com',
            'phone' => '',
            'whatsapp' => '',
            'salesOffice' => '',
            'regdOffice' => '',
            'social' => [
                'facebook' => '',
                'instagram' => '',
                'youtube' => '',
            ],
        ],
        'shop' => [
            'gst_rate' => 18,
            'gst_included' => false,
            'return_days' => 7,
        ],
        'invoice' => [
            'seller_name' => '',
            'seller_address' => '',
            'seller_gstin' => '',
            'seller_state' => 'Maharashtra',
            'seller_phone' => '',
            'seller_email' => '',
            'prefix' => 'AV-',
            'footer' => 'Thank you for shopping with AVIVO!',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | States
    |--------------------------------------------------------------------------
    |
    | The choices in the State list at checkout and in a customer's profile.
    |
    */

    'states' => [
        'Andhra Pradesh',
        'Arunachal Pradesh',
        'Assam',
        'Bihar',
        'Chhattisgarh',
        'Goa',
        'Gujarat',
        'Haryana',
        'Himachal Pradesh',
        'Jharkhand',
        'Karnataka',
        'Kerala',
        'Madhya Pradesh',
        'Maharashtra',
        'Manipur',
        'Meghalaya',
        'Mizoram',
        'Nagaland',
        'Odisha',
        'Punjab',
        'Rajasthan',
        'Sikkim',
        'Tamil Nadu',
        'Telangana',
        'Tripura',
        'Uttar Pradesh',
        'Uttarakhand',
        'West Bengal',
        'Andaman and Nicobar Islands',
        'Chandigarh',
        'Dadra and Nagar Haveli and Daman and Diu',
        'Delhi',
        'Jammu and Kashmir',
        'Ladakh',
        'Lakshadweep',
        'Puducherry',
        'Outside India',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cancel, return and replacement reasons
    |--------------------------------------------------------------------------
    |
    | The reasons a customer can pick when they ask about an order from their
    | account. The number of days after delivery that returns and replacements
    | are allowed is set in the admin panel (Settings > Tax and returns).
    |
    */

    'service_reasons' => [
        'cancel' => ['Ordered by mistake', 'Found a better price', 'Delivery is taking too long', 'Bathroom is not ready', 'Changed my mind', 'Other reason'],
        'return' => ['Damaged on arrival', 'Wrong product delivered', 'Not as described', 'Does not fit my bathroom', 'Quality problem', 'Other reason'],
        'replacement' => ['Damaged on arrival', 'Wrong product or colour', 'Missing parts', 'Manufacturing defect', 'Other reason'],
        'other' => ['Installation help', 'Invoice or GST correction', 'Change delivery address or date', 'Warranty claim', 'Other reason'],
    ],

];
