<?php

namespace App\Domain\Tips\Listeners;

use App\Domain\Tips\Events\TipStatusUpdated;
use App\Services\Sms\CitizenNotifier;
use Illuminate\Support\Facades\Log;

class SendTipStatusNotification
{
    public function __construct(protected CitizenNotifier $notifier)
    {
    }

    public function handle(TipStatusUpdated $event): void
    {
        try {
            $this->notifier->tipStatusUpdated($event->tip, $event->newStatus);
        } catch (\Throwable $e) {
            Log::error('[TipNotification] Failed to send SMS: ' . $e->getMessage(), [
                'tip_id' => $event->tip->id,
            ]);
        }
    }
}
