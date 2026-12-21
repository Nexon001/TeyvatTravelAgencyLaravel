<?php

/*
|--------------------------------------------------------------------------
| Security headers
|--------------------------------------------------------------------------
| Read by App\Http\Middleware\SecurityHeaders.
*/

return [

    /*
     * Content-Security-Policy: "report-only" (default) logs violations in the browser console without blocking
     * anything, so you can browse the whole site first and look for warnings. Switch to "enforce" once the console
     * is clean on every page, or "off" to send no policy.
     */
    'csp' => env('SECURITY_CSP', 'report-only'),

    /*
     * Tell browsers to use HTTPS only (Strict-Transport-Security). Sent only on HTTPS responses.
     * Turn it on once the live site works over HTTPS; browsers remember it for a year.
     */
    'hsts' => (bool) env('SECURITY_HSTS', false),

    /*
     * Where the site may load things from. Google Fonts is allowed because the layout still uses it;
     * remove the two Google hosts after self-hosting the fonts.
     */
    'policy' => [
        "default-src 'self'",
        "script-src 'self'",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data:",
        "connect-src 'self'",
        "form-action 'self'",
        "base-uri 'self'",
        "object-src 'none'",
        "frame-ancestors 'none'",
    ],

];
