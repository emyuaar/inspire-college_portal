<?php

/*
 * Demo partner portal (17 Dec 2026). Only a separate demo install sets DEMO_MODE=true (its own .env, its own demo
 * databases). When on, App\Providers\DemoModeServiceProvider turns every outside call off: all mailers write to the
 * log, HTTP calls (Microsoft Graph, SharePoint) get a fake "switched off" reply, Stripe and Microsoft keys are blanked.
 * The demo:* commands refuse to run unless this is on and every database name contains "demo".
 */
return [
    'enabled' => (bool) env('DEMO_MODE', false),

    // Where demo:build copies the schema and reference data (courses, prices, lessons) from: the live databases.
    // The demo database user should only have SELECT on these, so the demo can never change live data.
    'source' => [
        'mysql_crm' => env('DEMO_SOURCE_CRM_DATABASE'),
        'mysql_portal' => env('DEMO_SOURCE_PORTAL_DATABASE'),
        'mysql_website' => env('DEMO_SOURCE_WEBSITE_DATABASE'),
    ],

    // The login admissions hand to the partner.
    'partner' => [
        'email' => env('DEMO_PARTNER_EMAIL', 'demo.partner@inspirecollegeoflearning.com'),
        'password' => env('DEMO_PARTNER_PASSWORD'),
        'first_name' => env('DEMO_PARTNER_FIRST_NAME', 'Demo'),
        'last_name' => env('DEMO_PARTNER_LAST_NAME', 'Partner'),
        'company' => env('DEMO_PARTNER_COMPANY', 'Demo Education Partners Ltd'),
    ],
];
