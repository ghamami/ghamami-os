<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * کاربر غیرفعال‌شده حتی با نشست باز هم فوراً بیرون انداخته می‌شود.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return ApiResponse::fail(__('auth.inactive'), 401);
            }

            return redirect()->route('login')->withErrors(['username' => __('auth.inactive')]);
        }

        return $next($request);
    }
}
