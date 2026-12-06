<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StoreSafeLoginRedirect
{
    /**
     * Store a same-site return path supplied by the session-expiration handler.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->is('login')) {
            $redirect = $request->query('redirect');

            if (is_string($redirect) && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
                $request->session()->put('url.intended', url($redirect));
            }

            if ($request->boolean('expired')) {
                $request->session()->flash('status', 'Sua sessão expirou. Faça login novamente.');
            }
        }

        return $next($request);
    }
}
