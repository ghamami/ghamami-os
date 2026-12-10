<?php

namespace App\Services\Messaging;

use App\Models\Customer;

/** جایگذاری متغیرهای قالب: {name} {first_name} {link} */
final class TemplateRenderer
{
    public function render(string $body, Customer $customer, ?string $customLink = null): string
    {
        $first = $customer->first_name ?: 'مشتری';
        $name = $customer->full_name ?: 'مشتری';
        $link = ($customLink !== null && trim($customLink) !== '')
            ? trim($customLink)
            : (string) config('messaging.shop_url');

        $text = strtr($body, [
            '{name}' => $name,
            '{first_name}' => $first,
            '{link}' => $link,
        ]);

        return trim($text);
    }
}
