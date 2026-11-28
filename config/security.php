<?php

/** Security settings (S3-34). */
return [
    // Admins must turn on two-factor login before they can open /admin pages (FR-4).
    // Only switched off in the automated tests (phpunit.xml) so older admin tests keep working.
    'admin_two_factor' => (bool) env('SECURITY_ADMIN_TWO_FACTOR', true),

    // Sites the browser may load from, besides this one (FR-5).
    'csp' => [
        'style' => ['https://fonts.googleapis.com'],
        'font' => ['https://fonts.gstatic.com'],
        'img' => ['https://image.tmdb.org'],
        'frame' => ['https://www.youtube-nocookie.com', 'https://www.youtube.com'],
    ],
];
