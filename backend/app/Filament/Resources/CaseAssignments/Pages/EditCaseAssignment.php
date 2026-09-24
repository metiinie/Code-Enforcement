<?php

namespace App\Filament\Resources\CaseAssignments\Pages;

use App\Filament\Resources\CaseAssignmentResource;
use App\Models\Officer;
use App\Models\Complaint;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditCaseAssignment extends EditRecord
{
    protected static string $resource = CaseAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $complaintId = $this->data['complaint_id'] ?? $this->record->complaint_id;
        $officerId = $this->data['officer_id'] ?? $this->record->officer_id;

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
     * Keep the related Complaint synchronized when assignment details or officer change.
     */
    protected function afterSave(): void
    {
        $assignment = $this->record;

        if ($assignment->complaint_id && $assignment->officer_id) {
            $officer = Officer::with('user')->find($assignment->officer_id);
            $complaint = $assignment->complaint;

            if ($complaint && $officer && $officer->user_id) {
                try {
                    $complaint->update([
                        'assigned_to' => $officer->user_id,
                        'status'      => $assignment->status === 'completed' ? 'resolved' : 'assigned',
                        'assigned_at' => $complaint->assigned_at ?? now(),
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
