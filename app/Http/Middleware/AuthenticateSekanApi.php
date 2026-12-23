<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSekanApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = (string) config('sekan.api_token', '');
        $providedToken = (string) $request->bearerToken();

        if ($configuredToken === '' || $providedToken === '' || ! hash_equals($configuredToken, $providedToken)) {
            return ApiResponse::fail(__('ui.errors.unauthenticated'), 401);
        }

        return $next($request);
    }
}
