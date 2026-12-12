<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($permission === 'menus.manage') {
                return $request->expectsJson()
                    ? ApiResponse::fail(__('ui.errors.forbidden'), 403)
                    : abort(403, __('ui.errors.forbidden'));
            }

            return $request->expectsJson()
                ? ApiResponse::fail(__('ui.errors.unauthenticated'), 401)
                : redirect()->route('login');
        }

        if (! $user->hasPermission($permission)) {
            return $request->expectsJson()
                ? ApiResponse::fail(__('ui.errors.forbidden'), 403)
                : abort(403, __('ui.errors.forbidden'));
        }

        return $next($request);
    }
}
