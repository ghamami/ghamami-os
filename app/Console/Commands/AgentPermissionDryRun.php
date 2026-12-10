<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;

/**
 * Read-only preview of permissions currently used to filter agent navigation.
 */
class AgentPermissionDryRun extends Command
{
    protected $signature = 'permissions:agent-dry-run';

    protected $description = 'پیش‌نمایش read-only اثر افزودن permissionهای منوی کارشناس به routeها';

    /**
     * Route-name prefixes mirror the permission-filtered entries in Navigation.
     *
     * @var array<string, string>
     */
    private const NAVIGATION_PERMISSIONS = [
        'agent.customers' => 'customers.view_own',
        'agent.pool' => 'pool.claim',
        'agent.followups' => 'followups.view',
        'agent.bulk' => 'messages.send',
        'agent.messages.logs' => 'messages.logs_own',
        'agent.surveys' => 'surveys.participate',
        'agent.issues' => 'issues.report',
        'agent.leaderboard' => 'leaderboard.view',
    ];

    public function handle(): int
    {
        $routes = collect(Route::getRoutes())
            ->filter(fn (RoutingRoute $route) => str_starts_with((string) $route->getName(), 'agent.'))
            ->sortBy(fn (RoutingRoute $route) => (string) $route->getName())
            ->values();

        $routePermissions = $routes
            ->mapWithKeys(function (RoutingRoute $route): array {
                $name = (string) $route->getName();
                $permission = $this->permissionForRoute($name);

                return $permission === null ? [] : [$name => $permission];
            });

        $this->info('پیش‌نمایش فقط‌خواندنی است؛ هیچ داده‌ای تغییر نمی‌کند.');
        $this->newLine();
        $this->line('Routeهای کارشناس که در Navigation با permission فیلتر می‌شوند:');

        $mappingRows = [];
        foreach ($routes as $route) {
            $name = (string) $route->getName();
            $permission = $routePermissions->get($name);

            if ($permission === null) {
                continue;
            }

            $mappingRows[] = [
                implode('|', $route->methods()),
                $route->uri(),
                $name,
                $permission,
            ];
        }

        $this->table(['Method', 'URI', 'Route name', 'Permission'], $mappingRows);

        try {
            $activeUsers = User::query()
                ->where('is_active', true)
                ->with('customRole')
                ->orderBy('id')
                ->get();
        } catch (QueryException $exception) {
            $this->newLine();
            $this->error('به دیتابیس CRM وصل نشدم؛ فهرست routeها بالا است، اما اثر روی کاربران قابل محاسبه نیست.');
            $this->line('دلیل: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->line('کاربران فعالی که با اعمال این middlewareها دسترسی routeهای زیر را از دست می‌دهند:');

        $impactRows = [];
        foreach ($activeUsers as $user) {
            $deniedRoutes = $routePermissions
                ->filter(fn (string $permission) => ! $user->hasPermission($permission))
                ->keys();

            if ($deniedRoutes->isEmpty()) {
                continue;
            }

            $permissionGroups = $deniedRoutes
                ->groupBy(fn (string $routeName) => $routePermissions->get($routeName))
                ->map(fn ($names, $permission) => $permission.': '.$names->implode(', '))
                ->values()
                ->implode("\n");

            $impactRows[] = [
                $user->id,
                $user->name,
                $user->username,
                $user->role,
                $user->customRole?->name ?? ($user->custom_role_id ? 'نقش سفارشی ناموجود' : 'بدون نقش سفارشی'),
                $permissionGroups,
            ];
        }

        if ($impactRows === []) {
            $this->info('هیچ کاربر فعالی از routeهای فهرست‌شده محروم نمی‌شود.');
        } else {
            $this->table(
                ['User ID', 'Name', 'Username', 'Legacy role', 'Custom role', 'Denied route(s) by permission'],
                $impactRows
            );
        }

        $unmappedRoutes = $routes
            ->reject(fn (RoutingRoute $route) => $this->permissionForRoute((string) $route->getName()) !== null)
            ->map(fn (RoutingRoute $route) => [
                implode('|', $route->methods()),
                $route->uri(),
                $route->getName(),
            ])
            ->all();

        $this->newLine();
        $this->line('Routeهایی که Navigation برایشان permission تعیین نکرده و در این dry-run تغییری نمی‌کنند:');
        $this->table(['Method', 'URI', 'Route name'], $unmappedRoutes);

        return self::SUCCESS;
    }

    private function permissionForRoute(string $routeName): ?string
    {
        foreach (self::NAVIGATION_PERMISSIONS as $prefix => $permission) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix.'.')) {
                return $permission;
            }
        }

        return null;
    }
}
