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

    /**
     * The number of times the queued listener may be attempted.
     */
    public int $tries = 3;

    /**
     * Number of seconds to wait before retrying.
     */
    public int $backoff = 10;

    /**
     * The name of the queue the job should be sent to.
     */
    public ?string $queue = 'default';

    public function __construct(protected CitizenNotifier $notifier)
    {
        $this->queue = config('sms.queue', 'default');
    }

    public function handle(TipStatusUpdated $event): void
    {
        try {
            $this->notifier->tipStatusUpdated($event->tip, $event->newStatus);
        } catch (\Throwable $e) {
            Log::error('[TipNotification] Failed to send SMS: ' . $e->getMessage(), [
                'tip_id' => $event->tip->id,
            ]);
            throw $e;
        }
    }
}
