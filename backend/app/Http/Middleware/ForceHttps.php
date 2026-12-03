<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirige HTTP -> HTTPS en production en tenant compte de X-Forwarded-Proto
 * derrière le reverse proxy Alwaysdata (sans boucle de redirection).
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->isProduction()) {
            return $next($request);
        }

        $forwardedProto = strtolower((string) $request->header('X-Forwarded-Proto', ''));
        $isHttps = $request->isSecure() || $forwardedProto === 'https';

        if (! $isHttps && ! $request->is('up')) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
