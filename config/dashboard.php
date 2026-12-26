<?php

return [
    /*
    | Dashboard image sources
    |
    | Use a public URL, an absolute URL, or a path relative to public/.
    | For example: 'images/dashboard-hero.jpg' or 'https://example.com/photo.jpg'.
    | Environment variables can be used in production or for local demos.
    */
    'images' => [
        'top_left' => env('DASHBOARD_IMAGE_TOP_LEFT'),
        'top_center' => env('DASHBOARD_IMAGE_TOP_CENTER'),
        'top_right' => env('DASHBOARD_IMAGE_TOP_RIGHT'),
        'main' => env('DASHBOARD_IMAGE_MAIN'),
    ],
];
