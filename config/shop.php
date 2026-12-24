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
        'product_page' => [
            'delivery_note' => 'Contact us for delivery and installation details',
            'option_note' => 'Option pictures are illustrative. Actual fittings may differ.',
            'warranty_lines' => ['15 years on frame', '5 years on acrylic body', '2 years on components (consumables are chargeable)'],
            'no_warranty_text' => 'The warranty for this product is as stated in your quotation or invoice.',
            'warranty_strip' => [
                ['title' => '15 Years', 'text' => 'Frame warranty'],
                ['title' => '5 Years', 'text' => 'Acrylic body warranty'],
                ['title' => '2 Years', 'text' => 'Component warranty'],
            ],
            'general_strip' => [
                ['title' => '3 Decades', 'text' => 'Of bathing solutions'],
                ['title' => 'Made for India', 'text' => 'Designed to suit Indian conditions'],
                ['title' => 'Custom Orders', 'text' => 'Tell us your requirement'],
            ],
            'support_strip' => ['title' => 'Assistance', 'text' => 'Sales and after-sales support'],
            'faq' => [
                ['question' => 'Does the price include delivery and installation?', 'answer' => 'Please contact us for delivery and installation details.'],
                ['question' => 'How can I pay?', 'answer' => 'Pay online with UPI, cards, net banking or wallets through Razorpay, or pay cash on delivery. Products priced on request are confirmed in a written quotation.'],
                ['question' => 'Can I ask for a custom order?', 'answer' => 'Yes. Tell us your requirement on the Customize page.'],
            ],
        ],
        'colors' => [
            'swatches' => [
                ['name' => 'White', 'hex' => '#ffffff'],
                ['name' => 'Ivory', 'hex' => '#fff4d8'],
                ['name' => 'Matt Black', 'hex' => '#222222'],
            ],
            'categories' => ['bathtubs' => ['White', 'Ivory']],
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
