<?php

namespace App\Services;

use App\Support\MenuCatalog;
use Illuminate\Validation\ValidationException;

final class MenuLayoutValidator
{
    private const MAX_DEPTH = 3;
    private const MAX_NODES = 100;
    private const MAX_LABEL_LENGTH = 60;

    /**
     * Validate and normalize a layout tree.
     *
     * Group nodes: {type, key, label, icon, hidden, children}
     * Link nodes:  {type, catalog_key, hidden}
     *
     * @return array<int, array<string, mixed>>
     */
    public function validate(mixed $tree): array
    {
        if (! is_array($tree) || ! array_is_list($tree)) {
            $this->fail('tree', 'ساختار منوی ارسالی معتبر نیست.');
        }

        $state = ['nodes' => 0, 'groups' => [], 'links' => []];

        return $this->validateNodes($tree, 1, $state);
    }

    /**
     * @param array<int, mixed> $nodes
     * @param array{nodes: int, groups: array<string, bool>, links: array<string, bool>} $state
     * @return array<int, array<string, mixed>>
     */
    private function validateNodes(array $nodes, int $depth, array &$state): array
    {
        if ($depth > self::MAX_DEPTH) {
            $this->fail('tree', 'عمق منو نمی‌تواند بیشتر از سه سطح باشد.');
        }

        $clean = [];

        foreach ($nodes as $node) {
            $state['nodes']++;
            if ($state['nodes'] > self::MAX_NODES) {
                $this->fail('tree', 'منو نمی‌تواند بیشتر از صد گره داشته باشد.');
            }

            if (! is_array($node) || ! is_string($node['type'] ?? null)) {
                $this->fail('tree', 'یکی از گره‌های منو ساختار معتبری ندارد.');
            }

            $type = $node['type'];
            if ($type === 'accordion') {
                $this->assertExactKeys($node, ['type', 'key', 'label', 'icon', 'hidden', 'children']);
                $key = $node['key'] ?? null;
                $label = $node['label'] ?? null;
                $icon = $node['icon'] ?? null;
                $hidden = $node['hidden'] ?? false;
                $children = $node['children'] ?? null;

                if (! is_string($key) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_-]{0,59}$/', $key) || isset($state['groups'][$key])) {
                    $this->fail('tree', 'کلید آکاردئون نامعتبر یا تکراری است.');
                }
                if (! is_string($label) || trim($label) === '' || mb_strlen($label) > self::MAX_LABEL_LENGTH) {
                    $this->fail('tree', 'نام آکاردئون باید حداکثر شصت نویسه باشد.');
                }
                if (! is_string($icon) || ! in_array($icon, MenuCatalog::icons(), true)) {
                    $this->fail('tree', 'آیکون انتخاب‌شده مجاز نیست.');
                }
                if (! is_bool($hidden) || ! is_array($children) || ! array_is_list($children)) {
                    $this->fail('tree', 'تنظیمات آکاردئون معتبر نیست.');
                }

                $state['groups'][$key] = true;
                $clean[] = [
                    'type' => 'accordion',
                    'key' => $key,
                    'label' => trim($label),
                    'icon' => $icon,
                    'hidden' => $hidden,
                    'children' => $children === []
                        ? []
                        : $this->validateNodes($children, $depth + 1, $state),
                ];

                continue;
            }

            if ($type === 'link') {
                $this->assertExactKeys($node, ['type', 'catalog_key', 'hidden']);
                $catalogKey = $node['catalog_key'] ?? null;
                $hidden = $node['hidden'] ?? false;

                if (! is_string($catalogKey) || MenuCatalog::find($catalogKey) === null) {
                    $this->fail('tree', 'یکی از مقصدهای منو در کاتالوگ موجود نیست.');
                }
                if (isset($state['links'][$catalogKey])) {
                    $this->fail('tree', 'یک مقصد نمی‌تواند بیش از یک بار در منو قرار بگیرد.');
                }
                if (! is_bool($hidden)) {
                    $this->fail('tree', 'وضعیت نمایش پیوند معتبر نیست.');
                }

                $state['links'][$catalogKey] = true;
                $clean[] = [
                    'type' => 'link',
                    'catalog_key' => $catalogKey,
                    'hidden' => $hidden,
                ];

                continue;
            }

            $this->fail('tree', 'نوع گرهٔ منو مجاز نیست.');
        }

        return $clean;
    }

    /** @param array<string, mixed> $node @param array<int, string> $allowed */
    private function assertExactKeys(array $node, array $allowed): void
    {
        if (array_diff(array_keys($node), $allowed) !== []) {
            $this->fail('tree', 'گرهٔ منو شامل فیلدهای غیرمجاز است.');
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
