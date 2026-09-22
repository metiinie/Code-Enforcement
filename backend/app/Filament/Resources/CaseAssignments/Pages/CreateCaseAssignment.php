<?php

namespace App\Filament\Resources\CaseAssignments\Pages;

use App\Filament\Resources\CaseAssignmentResource;
use App\Models\Officer;
use Filament\Resources\Pages\CreateRecord;

class CreateCaseAssignment extends CreateRecord
{
    protected static string $resource = CaseAssignmentResource::class;

    /**
     * After creating a CaseAssignment, sync the related Complaint via Eloquent instance
     * so that ComplaintObserver executes (validating conflict-of-interest and sending SMS).
     */
    protected function afterCreate(): void
    {
        $assignment = $this->record;

        if ($assignment->complaint_id && $assignment->officer_id) {
            $officer = Officer::with('user')->find($assignment->officer_id);
            $complaint = $assignment->complaint;

            if ($complaint && $officer && $officer->user_id) {
                $complaint->update([
                    'assigned_to' => $officer->user_id,
                    'status'      => 'assigned',
                    'assigned_at' => now(),
                ]);
            }
        }
    }
}
