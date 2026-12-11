<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionVersion
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = filament()->auth()->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $sessionVersion = $request->session()->get('auth_version');

        if ($sessionVersion === null) {
            $request->session()->put('auth_version', $user->auth_version);
        } elseif ((int) $sessionVersion !== $user->auth_version) {
            filament()->auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login');
        }

        return $next($request);
    }
}
