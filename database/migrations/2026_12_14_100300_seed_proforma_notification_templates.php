<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TEMPLATES = [
        [
            'purpose' => 'proforma_registered',
            'title' => 'ثبت پیش‌فاکتور',
            'body' => 'هایپر یدک: پیش‌فاکتور {number} ثبت شد. نوع تحویل را انتخاب کنید: {link}',
        ],
        [
            'purpose' => 'proforma_warehouse',
            'title' => 'تحویل به انبار',
            'body' => 'هایپر یدک: پیش‌فاکتور {number} به انبار رفت. وضعیت: {status}',
        ],
        [
            'purpose' => 'proforma_sent',
            'title' => 'ارسال پیش‌فاکتور',
            'body' => 'هایپر یدک: پیش‌فاکتور {number} ارسال شد. {status}',
        ],
        [
            'purpose' => 'proforma_reminder',
            'title' => 'یادآوری نوع تحویل',
            'body' => 'هایپر یدک: نوع تحویل پیش‌فاکتور {number} هنوز انتخاب نشده. انتخاب: {link}',
        ],
    ];

    public function up(): void
    {
        $now = now();

        DB::table('message_templates')->insertOrIgnore(
            array_map(
                fn (array $template) => [
                    ...$template,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                self::TEMPLATES,
            )
        );
    }

    public function down(): void
    {
        // Keep these rows: an administrator may already have edited a default template.
    }
};
