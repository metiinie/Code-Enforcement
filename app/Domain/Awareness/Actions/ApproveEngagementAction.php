<?php

namespace App\Domain\Awareness\Actions;

use App\Models\AwarenessEngagement;
use App\Models\User;

class ApproveEngagementAction
{
    public function approve(AwarenessEngagement $engagement, User $approver): AwarenessEngagement
    {
        $engagement->update([
            'status'      => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_note' => null,
        ]);

        return $engagement->refresh();
    }

    public function reject(AwarenessEngagement $engagement, User $reviewer, string $rejectionNote): AwarenessEngagement
    {
        $engagement->update([
            'status'         => 'rejected',
            'approved_by'    => $reviewer->id,
            'approved_at'    => now(),
            'rejection_note' => $rejectionNote,
        ]);

        return $engagement->refresh();
    }
}
