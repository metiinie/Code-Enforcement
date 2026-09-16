<?php

namespace App\Domain\Tips\Listeners;

use App\Domain\Tips\Events\TipStatusUpdated;
use App\Services\Sms\CitizenNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendTipStatusNotification implements ShouldQueue
{
    use InteractsWithQueue;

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
