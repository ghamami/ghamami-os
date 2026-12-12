<?php

namespace App\Services;

use App\Models\MenuLayout;
use App\Models\User;
use App\Support\MenuCatalog;
use App\Support\Navigation;

final class MenuLayoutResolver
{
    /**
     * Resolve a user's sidebar, falling through user > custom role > global > existing default.
     *
     * @return array<int, array<string, mixed>>
     */
    public function resolve(User $user): array
    {
        $keys = ['user:'.$user->id];

        if ($user->custom_role_id !== null) {
            $keys[] = 'role:'.$user->custom_role_id;
        }

        $keys[] = 'global';

        foreach ($keys as $scopeKey) {
            $layout = MenuLayout::query()->where('scope_key', $scopeKey)->first();
            if (! $layout) {
                continue;
            }

            $resolved = $this->resolveNodes($layout->tree ?? [], $user);

            return $resolved !== [] ? $resolved : Navigation::groupsFor($user);
        }

        return Navigation::groupsFor($user);
    }

    /** @param array<int, mixed> $tree
     *  @return array<int, array<string, mixed>>
     */
    public function resolveTree(array $tree, User $user): array
    {
        return $this->resolveNodes($tree, $user);
    }

    /**
     * @param array<int, mixed> $nodes
     * @return array<int, array<string, mixed>>
     */
    private function resolveNodes(array $nodes, User $user): array
    {
        $resolved = [];

        foreach ($nodes as $node) {
            if (! is_array($node) || ! empty($node['hidden'])) {
                continue;
            }

            if (($node['type'] ?? null) === 'link') {
                $target = MenuCatalog::find((string) ($node['catalog_key'] ?? ''));
                if (! $target || ! MenuCatalog::isAvailableTo($target, $user)) {
                    continue;
                }

                $resolved[] = [
                    'type' => 'item',
                    'label' => __($target['label']),
                    'icon' => $target['icon'],
                    'url' => route($target['route']),
                    'active' => request()->routeIs($target['match'] ?? $target['route']),
                ];

                continue;
            }

            if (($node['type'] ?? null) !== 'accordion') {
                continue;
            }

            $children = $this->resolveNodes($node['children'] ?? [], $user);
            if ($children === []) {
                continue;
            }

            $hasActive = $this->branchHasActive($children);
            $resolved[] = [
                'type' => 'accordion',
                'key' => $node['key'],
                'label' => $node['label'],
                'icon' => $node['icon'],
                'open_default' => $hasActive,
                'has_active' => $hasActive,
                'children' => $children,
            ];
        }

        return $resolved;
    }

    /** @param array<int, array<string, mixed>> $children */
    private function branchHasActive(array $children): bool
    {
        foreach ($children as $child) {
            if (($child['type'] ?? null) === 'item' && ! empty($child['active'])) {
                return true;
            }
            if (($child['type'] ?? null) === 'accordion' && ! empty($child['has_active'])) {
                return true;
            }
        }

        return false;
    }
}
