<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        // 1. Check if user is logged in
        if (! $user) {
            return redirect('login');
        }

        // 2. Check if the user's role is one of the allowed roles.
        // The role column is cast to UserRole, so a missing role is null here.
        $userRole = $user->role?->value;

        if (! in_array($userRole, $roles, true)) {
            abort(403, 'Unauthorized action');
        }

        return $next($request);
    }
}
