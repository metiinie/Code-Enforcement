<?php

namespace App\Domain\Complaints\Listeners;

use App\Domain\Complaints\Events\ComplaintAssigned;
use App\Domain\Complaints\Events\ComplaintStatusUpdated;
use App\Services\Sms\CitizenNotifier;
use Illuminate\Support\Facades\Log;

class SendComplaintStatusNotification
{
    public function __construct(protected CitizenNotifier $notifier)
    {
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
        }
    }
}
