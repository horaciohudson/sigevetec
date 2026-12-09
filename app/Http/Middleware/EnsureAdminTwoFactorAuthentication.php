<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Laravel\Fortify\Features;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTwoFactorAuthentication
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->hasPermission('admin.access')
            && Features::enabled(Features::twoFactorAuthentication())
            && ! $user->hasEnabledTwoFactorAuthentication()) {
            $path = $request->getRequestUri();

            if (str_starts_with($path, '/admin/') && ! str_starts_with($path, '//')) {
                $request->session()->put('admin.intended_url', url($path));
            }

            return redirect()->route('security.edit');
        }

        return $next($request);
    }
}
