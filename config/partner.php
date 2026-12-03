<?php

/*
 * Partner portal settings (30 Nov 2026).
 *
 * bank: ICOL's bank details shown to partners on the payment step. Set them in the portal .env; until they are set
 * the portal tells partners to ask ICOL admissions for the details instead of showing empty boxes.
 * support_email: the partnership team's address (partnership@, 3 Dec 2026), shown on the dashboard, Help, payment and group pages.
 * video_url: the partner walkthrough video (YouTube link), shown on the dashboard when set.
 */
return [
    'bank' => [
        'account_name' => env('PARTNER_BANK_ACCOUNT_NAME'),
        'bank_name' => env('PARTNER_BANK_NAME'),
        'sort_code' => env('PARTNER_BANK_SORT_CODE'),
        'account_number' => env('PARTNER_BANK_ACCOUNT_NUMBER'),
        'iban' => env('PARTNER_BANK_IBAN'),
        'swift' => env('PARTNER_BANK_SWIFT'),
    ],
    'support_email' => env('PARTNER_SUPPORT_EMAIL', 'partnership@inspirecollegeoflearning.com'),
    'video_url' => env('PARTNER_VIDEO_URL'),
    // Typical time for ICOL to check a payment proof, shown to partners.
    'payment_check_time' => env('PARTNER_PAYMENT_CHECK_TIME', 'within 1 working day'),
];
