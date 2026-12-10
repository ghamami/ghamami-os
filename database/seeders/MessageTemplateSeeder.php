<?php

namespace Database\Seeders;

use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

/** قالب اولیه‌ی «لینک سایت». چندبار اجرا هم امن است و متن ویرایش‌شده را بازنویسی نمی‌کند. */
class MessageTemplateSeeder extends Seeder
{
    public function run(): void
    {
        MessageTemplate::firstOrCreate(
            ['purpose' => MessageTemplate::PURPOSE_SITE_LINK],
            [
                'title' => 'لینک فروشگاه',
                'body' => "سلام {name} عزیز\nلینک فروشگاه ما: {link}",
            ]
        );
    }
}
