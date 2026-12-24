<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the HSTS header so browsers only ever reach the site over HTTPS.
 *
 * Only sent on HTTPS responses: browsers ignore HSTS over plain HTTP, and it
 * keeps local `php artisan serve` on http://localhost unaffected. Vercel sets
 * X-Forwarded-Proto, which bootstrap/app.php already trusts, so secure() is
 * true behind the Vercel edge.
 *
 * includeSubDomains and preload are left off on purpose: they would also force
 * HTTPS on every other subdomain of the domain, and preload is very hard to
 * undo.
 */
class StrictTransportSecurity
{
    public const HEADER_VALUE = 'max-age=31536000';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->secure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', self::HEADER_VALUE);
        }

        return $response;
    }
}
