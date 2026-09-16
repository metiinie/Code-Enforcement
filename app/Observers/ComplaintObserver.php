<?php

namespace App\Observers;

use App\Domain\Complaints\Events\ComplaintAssigned;
use App\Domain\Complaints\Events\ComplaintStatusUpdated;
use App\Models\Complaint;
use App\Services\Cache\WidgetCacheManager;

class ComplaintObserver
{
    public function created(Complaint $complaint): void
    {
        WidgetCacheManager::invalidate('complaints');
    }

    public function updated(Complaint $complaint): void
    {
        WidgetCacheManager::invalidate('complaints');

        if ($complaint->wasChanged('status')) {
            $old = $complaint->getOriginal('status');
            $new = $complaint->status;

            event(new ComplaintStatusUpdated(
                $complaint,
                $old,
                $new,
                auth()->id()
            ));
        }

        if ($complaint->wasChanged('assigned_to') && $complaint->assigned_to) {
            event(new ComplaintAssigned(
                $complaint,
                $complaint->assigned_to
            ));
        }
    }

    public function deleted(Complaint $complaint): void
    {
        WidgetCacheManager::invalidate('complaints');
    }
}
