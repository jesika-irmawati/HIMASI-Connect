<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Ensure the authenticated user owns every permission required by the route.
     *
     * Multiple middleware parameters are treated as an AND requirement:
     * `permission:forum.view,forum.create` requires both permissions.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $permissions = array_values(array_filter(
            array_map('trim', $permissions),
            fn (string $permission): bool => $permission !== ''
        ));

        $user = $request->user();

        if ($permissions === [] || $user === null || ! $user->isActive()) {
            abort(Response::HTTP_FORBIDDEN, __('auth.forbidden'));
        }

        foreach ($permissions as $permission) {
            if (! $user->hasPermission($permission)) {
                abort(Response::HTTP_FORBIDDEN, __('auth.forbidden'));
            }
        }

        return $next($request);
    }
}
