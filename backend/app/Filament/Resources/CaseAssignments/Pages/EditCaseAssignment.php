<?php

namespace App\Filament\Resources\CaseAssignments\Pages;

use App\Filament\Resources\CaseAssignmentResource;
use App\Models\Officer;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCaseAssignment extends EditRecord
{
    protected static string $resource = CaseAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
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
                $complaint->update([
                    'assigned_to' => $officer->user_id,
                    'status'      => $assignment->status === 'completed' ? 'resolved' : 'assigned',
                    'assigned_at' => $complaint->assigned_at ?? now(),
                ]);
            }
        }
    }
}
