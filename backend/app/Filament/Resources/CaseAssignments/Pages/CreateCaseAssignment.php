<?php

namespace App\Filament\Resources\CaseAssignments\Pages;

use App\Filament\Resources\CaseAssignmentResource;
use App\Models\Officer;
use App\Models\Complaint;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateCaseAssignment extends CreateRecord
{
    protected static string $resource = CaseAssignmentResource::class;

    protected function beforeCreate(): void
    {
        $complaintId = $this->data['complaint_id'] ?? null;
        $officerId = $this->data['officer_id'] ?? null;

        if ($complaintId && $officerId) {
            $complaint = Complaint::find($complaintId);
            $officer = Officer::with('user')->find($officerId);

            if ($complaint && $officer?->user && ! $complaint->canBeInvestigatedBy($officer->user)) {
                if ($complaint->isInternalAffairs() && ! $officer->user->hasAnyRole(['super_admin', 'admin', 'call_center_manager', 'supervisor'])) {
                    throw ValidationException::withMessages([
                        'officer_id' => 'Segregation of Duties: Internal affairs and officer misconduct complaints cannot be assigned to regular field officers.',
                    ]);
                }

                throw ValidationException::withMessages([
                    'officer_id' => 'Conflict of Interest: A complaint cannot be assigned to the officer referenced in the grievance.',
                ]);
            }
        }
    }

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
                try {
                    $complaint->update([
                        'assigned_to' => $officer->user_id,
                        'status'      => 'assigned',
                        'assigned_at' => now(),
                    ]);
                } catch (\DomainException $e) {
                    Notification::make()
                        ->title('Assignment Synced with Notice')
                        ->body($e->getMessage())
                        ->warning()
                        ->send();
                }
            }
        }
    }
}
