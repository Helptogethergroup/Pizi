<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Only the real site (pizi.in) may appear in Google: every other address (test.pizi.in, localhost ...) is told not to be indexed. */
class NoIndexOutsideLive
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!in_array(strtolower($request->getHost()), ['pizi.in', 'www.pizi.in'], true)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
