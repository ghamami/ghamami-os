<?php

namespace App\Support;

use App\Models\User;

final class MenuCatalog
{
    /**
     * Static, permission-aware link targets available to sidebar layouts.
     *
     * @return array<string, array{label: string, icon: string, route: string, permission: ?string, roles: array<int, string>, panel: string, match?: string}>
     */
    public static function all(): array
    {
        return [
            'agent.dashboard' => self::target('ui.nav.dashboard', 'home', 'agent.dashboard', null, 'agent', ['agent']),
            'agent.customers' => self::target('ui.nav.my_customers', 'users', 'agent.customers', 'customers.view_own', 'agent', ['agent.customers*']),
            'agent.pool' => self::target('ui.nav.pool', 'inbox', 'agent.pool', 'pool.claim', 'agent', ['agent.pool*']),
            'agent.followups' => self::target('ui.nav.followups', 'calendar', 'agent.followups', 'followups.view', 'agent', ['agent.followups*']),
            'agent.bulk' => self::target('ui.nav.bulk_send', 'send', 'agent.bulk', 'messages.send', 'agent'),
            'agent.messages.logs' => self::target('ui.nav.my_message_logs', 'chat', 'agent.messages.logs', 'messages.logs_own', 'agent', ['agent.messages*']),
            'agent.surveys' => self::target('ui.nav.surveys', 'clipboard', 'agent.surveys', 'surveys.participate', 'agent', ['agent.surveys*']),
            'agent.issues' => self::target('ui.nav.site_issue_report', 'exclamation', 'agent.issues', 'issues.report', 'agent', ['agent.issues*']),
            'agent.leaderboard' => self::target('ui.nav.leaderboard', 'trophy', 'agent.leaderboard', 'leaderboard.view', 'agent'),
            'admin.distribution' => self::target('ui.nav.distribution', 'shuffle', 'admin.distribution', 'distribution.manage', 'admin'),
            'admin.imports' => self::target('ui.nav.imports', 'upload', 'admin.imports', 'imports.run', 'admin', ['admin.imports*']),
            'admin.followups' => self::target('ui.nav.followup_calendar', 'calendar', 'admin.followups', 'followups.view_all', 'admin', ['admin.followups*']),
            'admin.reports' => self::target('ui.nav.reports', 'chart', 'admin.reports', 'reports.view', 'admin', ['admin.reports*'], ['admin']),
            'admin.customers' => self::target('ui.nav.all_customers', 'users', 'admin.customers', 'customers.view_all', 'admin', ['admin.customers*']),
            'admin.issues' => self::target('ui.nav.site_issues', 'exclamation', 'admin.issues', 'issues.manage', 'admin', ['admin.issues*']),
            'admin.surveys' => self::target('ui.nav.surveys', 'clipboard', 'admin.surveys', 'surveys.manage', 'admin'),
            'admin.users' => self::target('ui.nav.users', 'user-cog', 'admin.users', 'users.manage', 'admin', ['admin.users*']),
            'admin.roles' => self::target('ui.nav.roles', 'tag', 'admin.roles', 'roles.manage', 'admin', ['admin.roles*']),
            'admin.statuses' => self::target('ui.nav.statuses', 'tag', 'admin.statuses', 'statuses.manage', 'admin', ['admin.statuses*']),
            'admin.templates' => self::target('ui.nav.templates', 'chat', 'admin.templates', 'templates.manage', 'admin', ['admin.templates*']),
            'admin.settings' => self::target('ui.nav.settings', 'cog', 'admin.settings', 'settings.manage', 'admin'),
            'admin.logs.messages' => self::target('ui.nav.message_logs', 'document', 'admin.logs.messages', 'messages.logs_all', 'admin'),
            'admin.logs.activities' => self::target('ui.nav.activity_logs', 'clipboard', 'admin.logs.activities', 'logs.activities', 'admin'),
        ];
    }

    /** @return array<int, string> */
    public static function icons(): array
    {
        return [
            'home', 'users', 'user-cog', 'inbox', 'calendar', 'trophy', 'send',
            'chart', 'cog', 'upload', 'shuffle', 'document', 'clipboard', 'tag',
            'chat', 'exclamation', 'phone', 'info',
        ];
    }

    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** @param array<string, mixed> $target */
    public static function isAvailableTo(array $target, User $user): bool
    {
        if (! empty($target['roles']) && ! in_array($user->role, $target['roles'], true)) {
            return false;
        }

        return empty($target['permission']) || $user->hasPermission($target['permission']);
    }

    /**
     * @param array<int, string> $match
     * @param array<int, string> $roles
     * @return array{label: string, icon: string, route: string, permission: ?string, roles: array<int, string>, panel: string, match?: string}
     */
    private static function target(
        string $label,
        string $icon,
        string $route,
        ?string $permission,
        string $panel,
        array $match = [],
        array $roles = [],
    ): array {
        return [
            'label' => $label,
            'icon' => $icon,
            'route' => $route,
            'permission' => $permission,
            'roles' => $roles,
            'panel' => $panel,
            ...($match !== [] ? ['match' => $match[0]] : []),
        ];
    }
}
