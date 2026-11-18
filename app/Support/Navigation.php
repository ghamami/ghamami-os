<?php

namespace App\Support;

use App\Models\User;

/**
 * تنها منبع منوی سایدبار و پالت جستجوی سراسری (Ctrl+K).
 * هر آیتم: route, label (کلید lang), icon, match (الگوی routeIs)
 */
final class Navigation
{
    /** @return array<int, array{title: string|null, items: array<int, array<string, mixed>>}> */
    public static function groupsFor(User $user): array
    {
        $groups = $user->isAdmin() ? self::admin() : self::agent();

        return array_map(function (array $group) {
            return [
                'title' => isset($group['title']) ? __($group['title']) : null,
                'items' => array_map(fn (array $item) => [
                    'label' => __($item['label']),
                    'icon' => $item['icon'],
                    'url' => route($item['route']),
                    'active' => request()->routeIs($item['match'] ?? $item['route']),
                ], $group['items']),
            ];
        }, $groups);
    }

    /** لیست تخت برای پالت جستجو */
    public static function paletteFor(User $user): array
    {
        return collect(self::groupsFor($user))
            ->flatMap(fn ($g) => $g['items'])
            ->map(fn ($i) => [
                'label' => $i['label'],
                'url' => $i['url'],
                'icon' => $i['icon'],
                'keywords' => Fa::normalize($i['label']),
            ])
            ->values()
            ->all();
    }

    private static function agent(): array
    {
        return [
            ['title' => null, 'items' => [
                ['route' => 'agent.dashboard', 'label' => 'ui.nav.dashboard', 'icon' => 'home'],
                ['route' => 'agent.customers', 'label' => 'ui.nav.my_customers', 'icon' => 'users', 'match' => 'agent.customers*'],
                ['route' => 'agent.pool', 'label' => 'ui.nav.pool', 'icon' => 'inbox', 'match' => 'agent.pool*'],
                ['route' => 'agent.followups', 'label' => 'ui.nav.followups', 'icon' => 'calendar'],
                ['route' => 'agent.bulk', 'label' => 'ui.nav.bulk_send', 'icon' => 'send'],
                ['route' => 'agent.leaderboard', 'label' => 'ui.nav.leaderboard', 'icon' => 'trophy'],
            ]],
        ];
    }

    private static function admin(): array
    {
        return [
            ['title' => null, 'items' => [
                ['route' => 'admin.dashboard', 'label' => 'ui.nav.dashboard', 'icon' => 'home'],
                ['route' => 'admin.customers', 'label' => 'ui.nav.all_customers', 'icon' => 'users', 'match' => 'admin.customers*'],
                ['route' => 'admin.distribution', 'label' => 'ui.nav.distribution', 'icon' => 'shuffle'],
                ['route' => 'admin.imports', 'label' => 'ui.nav.imports', 'icon' => 'upload', 'match' => 'admin.imports*'],
                ['route' => 'admin.reports', 'label' => 'ui.nav.reports', 'icon' => 'chart', 'match' => 'admin.reports*'],
            ]],
            ['title' => 'ui.nav.group_manage', 'items' => [
                ['route' => 'admin.users', 'label' => 'ui.nav.users', 'icon' => 'user-cog', 'match' => 'admin.users*'],
                ['route' => 'admin.statuses', 'label' => 'ui.nav.statuses', 'icon' => 'tag', 'match' => 'admin.statuses*'],
                ['route' => 'admin.templates', 'label' => 'ui.nav.templates', 'icon' => 'chat', 'match' => 'admin.templates*'],
                ['route' => 'admin.settings', 'label' => 'ui.nav.settings', 'icon' => 'cog'],
            ]],
            ['title' => 'ui.nav.group_logs', 'items' => [
                ['route' => 'admin.logs.messages', 'label' => 'ui.nav.message_logs', 'icon' => 'document'],
                ['route' => 'admin.logs.activities', 'label' => 'ui.nav.activity_logs', 'icon' => 'clipboard'],
            ]],
        ];
    }
}
