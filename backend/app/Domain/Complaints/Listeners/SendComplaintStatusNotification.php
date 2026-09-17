<?php

namespace App\Domain\Complaints\Listeners;

use App\Domain\Complaints\Events\ComplaintAssigned;
use App\Domain\Complaints\Events\ComplaintStatusUpdated;
use App\Services\Sms\CitizenNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendComplaintStatusNotification implements ShouldQueue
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

    public function handle(object $event): void
    {
        try {
            if ($event instanceof ComplaintStatusUpdated) {
                $this->notifier->complaintStatusUpdated($event->complaint, $event->newStatus);
            } elseif ($event instanceof ComplaintAssigned) {
                $this->notifier->complaintAssigned($event->complaint, $event->assignedToUserId);
            }
        } catch (\Throwable $e) {
            Log::error('[ComplaintNotification] Failed to send SMS: ' . $e->getMessage(), [
                'event' => get_class($event),
            ]);
            throw $e;
        }
    }
}
