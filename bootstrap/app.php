<?php

use App\Http\Middleware\AuthenticateSekanApi;
use App\Http\Middleware\EnsureCustomRoleIsActive;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureUserIsActive::class,
            'permission' => EnsurePermission::class,
            'custom-role-active' => EnsureCustomRoleIsActive::class,
            'sekan.api' => AuthenticateSekanApi::class,
        ]);

        // همه‌ی مسیرهای /agent/*، /admin/* و /dashboard (غیر از لاگین) در صورت قطع نشست JSON برمی‌گردانند
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('agent/*') || $request->is('admin/*')) {
                return null;
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('agent/*') || $request->is('admin/*')) {
                return \App\Http\Responses\ApiResponse::fail(__('ui.errors.unauthenticated'), 401);
            }
        });

        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('agent/*') || $request->is('admin/*')) {
                return \App\Http\Responses\ApiResponse::fail(__('ui.errors.forbidden'), 403);
            }
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('agent/*') || $request->is('admin/*')) {
                return \App\Http\Responses\ApiResponse::fail(
                    $e->validator->errors()->first() ?: __('ui.errors.validation'),
                    422,
                    ['errors' => $e->validator->errors()->toArray()]
                );
            }
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $request) {
            $status = $e->getStatusCode();

            if ($request->expectsJson() || $request->is('api/*')) {
                $message = match ($status) {
                    403 => __('ui.errors.forbidden'),
                    404 => __('ui.errors.not_found'),
                    419 => __('ui.errors.expired'),
                    429 => __('ui.errors.throttled'),
                    default => $status >= 500 ? __('ui.errors.server') : ($e->getMessage() ?: __('ui.errors.server')),
                };

                return \App\Http\Responses\ApiResponse::fail($message, $status);
            }

            if (view()->exists("errors.{$status}")) {
                return response()->view("errors.{$status}", ['exception' => $e], $status);
            }

            return null;
        });
    })->create();
