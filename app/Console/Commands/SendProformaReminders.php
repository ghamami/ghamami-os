<?php

namespace App\Console\Commands;

use App\Services\ProformaNotificationService;
use Illuminate\Console\Command;

class SendProformaReminders extends Command
{
    protected $signature = 'proformas:send-reminders';

    protected $description = 'Queue reminders for eligible proformas that still lack a delivery choice';

    public function handle(ProformaNotificationService $notifications): int
    {
        $count = $notifications->runReminders();
        $this->info("Queued {$count} proforma reminder(s).");

        return self::SUCCESS;
    }
}
