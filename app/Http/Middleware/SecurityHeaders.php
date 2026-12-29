<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Safety headers on every page and API answer:
 *  - no other website can show a Pizi page inside a frame (stops click-jacking tricks),
 *  - the browser never guesses a file's type (an upload cannot pass for a script),
 *  - other sites are told only "pizi.in", not the full address the visitor came from,
 *  - browsers keep to https for a year once they have seen the site over https,
 *  - the PHP version is not announced.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        $headers = $response->headers;
        $headers->remove('X-Powered-By');

        $set = function (string $name, string $value) use ($headers) {
            if (!$headers->has($name)) {
                $headers->set($name, $value);
            }
        };

        $set('X-Frame-Options', 'SAMEORIGIN');
        $set('X-Content-Type-Options', 'nosniff');
        $set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $set('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=(self)');

        // Only for the Pizi sites over https; sub-sites are left out on purpose, as some may still be on http.
        if ($request->isSecure() && preg_match('/(^|\.)pizi\.in$/i', $request->getHost())) {
            $set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
