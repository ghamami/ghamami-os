<?php

namespace App\Support;

use App\Models\User;

/**
 * تنها منبع منوی سایدبار (آکاردئونیِ پیش‌فرض‌بسته با احترام به دسترسی رول‌ها)
 * و پالت جستجوی سراسری (Ctrl+K).
 */
final class Navigation
{
    /** @return array<int, array<string, mixed>> */
    public static function groupsFor(User $user): array
    {
        // هر کسی که پرمیژن کارشناس دارد منوی کارشناس را میبیند؛
        // اگر پرمیژن ادمین هم داشت، منوی ادمین ALSO اضافه میشود (نه جایگزین آن).
        $structures = [];

        if ($user->isAdmin()) {
            $structures[] = self::adminStructure();
        } else {
            $structures[] = self::agentStructure();

            if (self::userHasAnyAdminPermission($user)) {
                $structures[] = self::adminStructure();
            }
        }

        $raw = array_merge(...$structures);

        $groups = self::hydrate($raw, $user);
        if ($user->hasPermission('menus.manage')) {
            self::appendMenuBuilder($groups);
        }

        return $groups;
    }

    /** @param array<int, array<string, mixed>> $nodes */
    private static function appendMenuBuilder(array &$nodes): void
    {
        foreach ($nodes as &$node) {
            if (($node['type'] ?? null) !== 'accordion') {
                continue;
            }
            if ($node['label'] === __('ui.nav.group_manage')) {
                $node['children'][] = [
                    'type' => 'item',
                    'label' => __('ui.nav.menus'),
                    'icon' => 'menu',
                    'url' => route('admin.menus.builder'),
                    'active' => request()->routeIs('admin.menus.builder'),
                ];

                return;
            }
            self::appendMenuBuilder($node['children']);
        }
    }

    /** لیست تخت برای پالت جستجو */
    public static function paletteFor(User $user): array
    {
        $items = [];
        $walk = function (array $nodes) use (&$walk, &$items, $user): void {
            foreach ($nodes as $node) {
                if (isset($node['permission']) && ! $user->hasPermission($node['permission'])) {
                    continue;
                }
                if (isset($node['route'])) {
                    $label = __($node['label']);
                    $items[] = [
                        'label' => $label,
                        'url' => route($node['route']),
                        'icon' => $node['icon'],
                        'keywords' => Fa::normalize($label),
                    ];
                }
                if (! empty($node['children'])) {
                    $walk($node['children']);
                }
            }
        };

        if ($user->isAdmin()) {
            $walk(self::adminStructure());
        } else {
            $walk(self::agentStructure());

            if (self::userHasAnyAdminPermission($user)) {
                $walk(self::adminStructure());
            }
        }

        return $items;
    }

    /** @param array<int, array<string, mixed>> $nodes */
    private static function hydrate(array $nodes, User $user): array
    {
        $hydrated = [];

        foreach ($nodes as $node) {
            if (isset($node['permission']) && ! $user->hasPermission($node['permission'])) {
                continue;
            }

            if (isset($node['route'])) {
                $hydrated[] = [
                    'type' => 'item',
                    'label' => __($node['label']),
                    'icon' => $node['icon'],
                    'url' => route($node['route']),
                    'active' => request()->routeIs($node['match'] ?? $node['route']),
                ];

                continue;
            }

            $children = self::hydrate($node['children'] ?? [], $user);
            if ($children === []) {
                continue;
            }

            $hasActive = self::branchHasActive($children);

            $hydrated[] = [
                'type' => 'accordion',
                'key' => $node['key'] ?? md5((string) ($node['label'] ?? '')),
                'label' => __($node['label']),
                'icon' => $node['icon'] ?? 'folder',
                'open_default' => $hasActive,
                'has_active' => $hasActive,
                'children' => $children,
            ];
        }

        return $hydrated;
    }

    /** @param array<int, array<string, mixed>> $children */
    private static function branchHasActive(array $children): bool
    {
        foreach ($children as $child) {
            if (($child['type'] ?? '') === 'item' && ! empty($child['active'])) {
                return true;
            }
            if (($child['type'] ?? '') === 'accordion' && ! empty($child['has_active'])) {
                return true;
            }
        }

        return false;
    }

    private static function userHasAnyAdminPermission(User $user): bool
    {
        $checks = [
            'admin.dashboard.view',
            'customers.view_all',
            'customers.assign',
            'distribution.manage',
            'imports.run',
            'followups.view_all',
            'issues.manage',
            'surveys.manage',
            'reports.view',
            'users.manage',
            'roles.manage',
            'menus.manage',
            'statuses.manage',
            'templates.manage',
            'settings.manage',
            'messages.logs_all',
            'logs.activities',
        ];
        foreach ($checks as $p) {
            if ($user->hasPermission($p)) {
                return true;
            }
        }

        return false;
    }

    private static function agentStructure(): array
    {
        return [
            [
                'route' => 'agent.dashboard',
                'label' => 'ui.nav.dashboard',
                'icon' => 'home',
            ],
            [
                'label' => 'ui.nav.proformas',
                'icon' => 'document',
                'children' => [
                    ['route' => 'proformas.dashboard', 'label' => 'ui.nav.proformas_dashboard', 'icon' => 'chart', 'match' => 'proformas.dashboard', 'permission' => 'proformas.view'],
                    ['route' => 'proformas.index', 'label' => 'ui.nav.proformas_list', 'icon' => 'document', 'match' => 'proformas.index', 'permission' => 'proformas.view'],
                    ['route' => 'proformas.activity', 'label' => 'ui.nav.proformas_activity', 'icon' => 'clipboard', 'match' => 'proformas.activity', 'permission' => 'proformas.view'],
                ],
            ],
            [
                'label' => 'ui.nav.customer_management_agent',
                'icon' => 'users',
                'children' => [
                    ['route' => 'agent.customers', 'label' => 'ui.nav.my_customers', 'icon' => 'users', 'match' => 'agent.customers*', 'permission' => 'customers.view_own'],
                    ['route' => 'agent.pool', 'label' => 'ui.nav.pool', 'icon' => 'inbox', 'match' => 'agent.pool*', 'permission' => 'pool.claim'],
                    ['route' => 'agent.followups', 'label' => 'ui.nav.followups', 'icon' => 'calendar', 'match' => 'agent.followups*', 'permission' => 'followups.view'],
                    ['route' => 'agent.bulk', 'label' => 'ui.nav.bulk_send', 'icon' => 'send', 'permission' => 'messages.send'],
                    ['route' => 'agent.messages.logs', 'label' => 'ui.nav.my_message_logs', 'icon' => 'chat', 'match' => 'agent.messages*', 'permission' => 'messages.logs_own'],
                    ['route' => 'agent.surveys', 'label' => 'ui.nav.surveys', 'icon' => 'clipboard', 'match' => 'agent.surveys*', 'permission' => 'surveys.participate'],
                    ['route' => 'agent.issues', 'label' => 'ui.nav.site_issue_report', 'icon' => 'exclamation', 'match' => 'agent.issues*', 'permission' => 'issues.report'],
                    ['route' => 'agent.leaderboard', 'label' => 'ui.nav.leaderboard', 'icon' => 'trophy', 'permission' => 'leaderboard.view'],
                ],
            ],
        ];
    }

    private static function adminStructure(): array
    {
        return [
            [
                'label' => 'ui.nav.proformas',
                'icon' => 'document',
                'children' => [
                    ['route' => 'proformas.dashboard', 'label' => 'ui.nav.proformas_dashboard', 'icon' => 'chart', 'match' => 'proformas.dashboard', 'permission' => 'proformas.view'],
                    ['route' => 'proformas.index', 'label' => 'ui.nav.proformas_list', 'icon' => 'document', 'match' => 'proformas.index', 'permission' => 'proformas.view'],
                    ['route' => 'proformas.activity', 'label' => 'ui.nav.proformas_activity', 'icon' => 'clipboard', 'match' => 'proformas.activity', 'permission' => 'proformas.view'],
                ],
            ],
            [
                'label' => 'ui.nav.customer_management_admin',
                'icon' => 'users',
                'children' => [
                    [
                        'label' => 'ui.nav.group_tools',
                        'icon' => 'cog',
                        'children' => [
                            ['route' => 'admin.distribution', 'label' => 'ui.nav.distribution', 'icon' => 'shuffle', 'permission' => 'distribution.manage'],
                            ['route' => 'admin.imports', 'label' => 'ui.nav.imports', 'icon' => 'upload', 'match' => 'admin.imports*', 'permission' => 'imports.run'],
                            ['route' => 'admin.followups', 'label' => 'ui.nav.followup_calendar', 'icon' => 'calendar', 'match' => 'admin.followups*', 'permission' => 'followups.view_all'],
                            ['route' => 'admin.reports', 'label' => 'ui.nav.reports', 'icon' => 'chart', 'match' => 'admin.reports*', 'permission' => 'reports.view'],
                        ],
                    ],
                    [
                        'label' => 'ui.nav.group_manage',
                        'icon' => 'user-cog',
                        'children' => [
                            ['route' => 'admin.customers', 'label' => 'ui.nav.all_customers', 'icon' => 'users', 'match' => 'admin.customers*', 'permission' => 'customers.view_all'],
                            ['route' => 'admin.issues', 'label' => 'ui.nav.site_issues', 'icon' => 'exclamation', 'match' => 'admin.issues*', 'permission' => 'issues.manage'],
                            ['route' => 'admin.surveys', 'label' => 'ui.nav.surveys', 'icon' => 'clipboard', 'match' => 'admin.surveys*', 'permission' => 'surveys.manage'],
                            ['route' => 'admin.users', 'label' => 'ui.nav.users', 'icon' => 'user-cog', 'match' => 'admin.users*', 'permission' => 'users.manage'],
                            ['route' => 'admin.roles', 'label' => 'ui.nav.roles', 'icon' => 'tag', 'match' => 'admin.roles*', 'permission' => 'roles.manage'],
                            ['route' => 'admin.statuses', 'label' => 'ui.nav.statuses', 'icon' => 'tag', 'match' => 'admin.statuses*', 'permission' => 'statuses.manage'],
                            ['route' => 'admin.templates', 'label' => 'ui.nav.templates', 'icon' => 'chat', 'match' => 'admin.templates*', 'permission' => 'templates.manage'],
                            ['route' => 'admin.settings', 'label' => 'ui.nav.settings', 'icon' => 'cog', 'permission' => 'settings.manage'],
                        ],
                    ],
                    [
                        'label' => 'ui.nav.group_logs',
                        'icon' => 'clipboard',
                        'children' => [
                            ['route' => 'admin.logs.messages', 'label' => 'ui.nav.message_logs', 'icon' => 'document', 'permission' => 'messages.logs_all'],
                            ['route' => 'admin.logs.activities', 'label' => 'ui.nav.activity_logs', 'icon' => 'clipboard', 'permission' => 'logs.activities'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
