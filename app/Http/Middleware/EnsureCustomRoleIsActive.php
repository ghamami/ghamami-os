<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomRoleIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->custom_role_id !== null) {
            $role = $user->relationLoaded('customRole')
                ? $user->customRole
                : $user->customRole()->first();

            if (! $role || ! $role->is_active) {
                if ($request->routeIs('logout')) {
                    return $next($request);
                }

                $message = __('auth.custom_role_inactive');

                if ($request->expectsJson()) {
                    return ApiResponse::fail($message, 403);
                }

                return response()->view('errors.inactive-role', ['message' => $message], 403);
            }
        }

        return $next($request);
    }
}
