<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Services\Messaging\MessageSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** ارسال به یک مشتری در صف. تلاش دوباره ندارد تا پیامک دوبار نرود. */
class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    /** @param array<int, string> $channels */
    public function __construct(
        public int $customerId,
        public ?int $userId,
        public string $templateBody,
        public array $channels,
        public ?int $templateId = null,
        public ?int $targetSiteId = null,
    ) {}

    public function handle(MessageSender $sender): void
    {
        $customer = Customer::query()->find($this->customerId);

        if (! $customer) {
            return;
        }

        $sender->send(
            $customer,
            $this->userId ? User::query()->find($this->userId) : null,
            $this->templateBody,
            $this->channels,
            $this->templateId ? MessageTemplate::query()->find($this->templateId) : null,
            $this->targetSiteId,
        );
    }
}
