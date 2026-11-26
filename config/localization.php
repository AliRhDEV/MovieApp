<?php

/*
 * Interface languages (S3-31). The key is the app locale saved in users.locale and the session.
 * name: shown in the switcher in its own script (UI-1). dir: text direction for <html dir>.
 * tmdb: language sent to TMDB so titles and overviews match the interface (FR-5).
 */
return [

    'locales' => [
        'en' => ['name' => 'English', 'dir' => 'ltr', 'tmdb' => 'en-US'],
        'ar' => ['name' => 'العربية', 'dir' => 'rtl', 'tmdb' => 'ar-LB'],
        'fr' => ['name' => 'Français', 'dir' => 'ltr', 'tmdb' => 'fr-FR'],
    ],

];
