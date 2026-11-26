<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Company and support details
    |--------------------------------------------------------------------------
    |
    | Shown on the public website, error pages and the device setup sheet.
    | Change them in .env, never in the views.
    |
    */

    // Times are stored in UTC; screens without a box timezone (company admin) show this one.
    'timezone' => env('DISPLAY_TIMEZONE', 'Asia/Dhaka'),

    // Local-day offset (minutes east of UTC) for a member who has no box yet. 360 = Asia/Dhaka.
    'default_tz_offset_min' => (int) env('DEFAULT_TZ_OFFSET_MIN', 360),

    'company_name' => env('COMPANY_NAME', 'SmartMMS'),
    'support_phone' => env('SUPPORT_PHONE', '+880 1700-000000'),
    'support_whatsapp' => env('SUPPORT_WHATSAPP', '+880 1700-000000'),
    'support_email' => env('SUPPORT_EMAIL', 'support@smartmms.test'),
    'support_hours' => env('SUPPORT_HOURS', 'Sat-Thu, 9:00 AM - 6:00 PM (Dhaka time)'),

    // The company (super admin) login created by SuperAdminSeeder.
    'superadmin' => [
        'name' => env('SUPERADMIN_NAME', 'Super Admin'),
        'email' => env('SUPERADMIN_EMAIL', 'superadmin@smartmms.test'),
        'password' => (string) env('SUPERADMIN_PASSWORD', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Website address for the box
    |--------------------------------------------------------------------------
    |
    | Printed on the device setup sheet and typed into the box setup portal. For a local
    | demo use the PC's LAN address (for example http://192.168.0.10:8000), because the
    | box cannot reach "localhost". Falls back to APP_URL.
    |
    */

    'website_address' => rtrim((string) (env('WEBSITE_ADDRESS') ?: env('APP_URL', 'http://localhost')), '/'),

];
