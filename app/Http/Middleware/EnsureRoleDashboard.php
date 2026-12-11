<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleDashboard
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

        $dashboardPaths = array_map(
            static fn (UserRole $role): string => trim($role->dashboardPath(), '/'),
            UserRole::cases(),
        );
        $requestedPath = trim($request->path(), '/');

        if (in_array($requestedPath, $dashboardPaths, true)
            && $requestedPath !== trim($user->role->dashboardPath(), '/')) {
            return redirect()->to($user->role->dashboardPath());
        }

        return $next($request);
    }
}
