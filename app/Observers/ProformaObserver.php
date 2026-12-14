<?php

namespace App\Observers;

use App\Models\Proforma;
use App\Services\ProformaNotificationService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class ProformaObserver implements ShouldHandleEventsAfterCommit
{
    public function created(Proforma $proforma): void
    {
        app(ProformaNotificationService::class)->queue($proforma, 'proforma_registered');
    }

    public function updated(Proforma $proforma): void
    {
        if (! $proforma->wasChanged('status')) {
            return;
        }

        $type = match ($proforma->status) {
            Proforma::STATUS_IN_WAREHOUSE => 'proforma_warehouse',
            Proforma::STATUS_SENT => 'proforma_sent',
            default => null,
        };

        if ($type !== null) {
            app(ProformaNotificationService::class)->queue($proforma, $type);
        }
    }
}
