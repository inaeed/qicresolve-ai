<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class QicResponseSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        // Fortify reads the request input, so hiding the checkbox alone is insufficient.
        if (app()->isProduction() && $request->isMethod('POST') && $request->routeIs('login.store')) {
            $request->merge(['remember' => false]);
        }

        abort_if(
            app()->isProduction() && ! $request->routeIs('logout') && $request->user()?->isDemoAccount(),
            403
        );

        $limit = match ($request->route()?->getName()) {
            'qic.complaints.store' => 20,
            'qic.issues.action' => 30,
            default => null,
        };
        $response = $limit === null
            ? $next($request)
            : app(ThrottleRequests::class)->handle(
                $request, $next, $limit, 1, $request->route()->getName().':'
            );
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        if ($request->user()) {
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
