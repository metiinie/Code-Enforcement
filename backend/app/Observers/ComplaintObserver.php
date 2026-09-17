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

    public function updating(Complaint $complaint): void
    {
        if ($complaint->isDirty('assigned_to') && $complaint->assigned_to) {
            $assignedUser = \App\Models\User::find($complaint->assigned_to);
            if ($assignedUser) {
                // Conflict of Interest: Accused officer cannot be assigned
                if (!empty($complaint->officer_name) && stripos($assignedUser->name, $complaint->officer_name) !== false) {
                    throw new \DomainException('Conflict of Interest: A complaint cannot be assigned to the officer named in the grievance.');
                }

                if (!empty($complaint->officer_badge)) {
                    $officerBadge = $assignedUser->officer?->badge_number;
                    if ($assignedUser->username === $complaint->officer_badge || ($officerBadge && $officerBadge === $complaint->officer_badge)) {
                        throw new \DomainException('Conflict of Interest: A complaint cannot be assigned to the officer whose badge is referenced in the grievance.');
                    }
                }

                // Segregation of Duties: Field officers cannot investigate internal affairs
                if ($complaint->isInternalAffairs() && $assignedUser->hasRole('field_officer') && ! $assignedUser->hasAnyRole(['super_admin', 'admin', 'call_center_manager', 'supervisor'])) {
                    throw new \DomainException('Segregation of Duties: Internal affairs and officer misconduct complaints cannot be assigned to regular field officers.');
                }
            }
        }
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
