<?php

return [

    /*
    | Content-Security-Policy mode: "enforce", "report-only" (log violations in the
    | browser console without blocking) or "off". Start with report-only if you add
    | new third-party assets, then switch back to enforce.
    */
    'csp_mode' => env('CSP_MODE', 'enforce'),

    // Optional extra origins (comma-separated) appended to script/style/connect/img sources.
    'csp_extra_sources' => array_values(array_filter(array_map('trim', explode(',', (string) env('CSP_EXTRA_SOURCES', ''))))),

    // Send Strict-Transport-Security on HTTPS responses (seconds). 0 disables.
    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),

];
