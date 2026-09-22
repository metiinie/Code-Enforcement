<?php

namespace App\Filament\Resources\Escalations\Pages;

use App\Filament\Resources\EscalationResource;
use App\Models\Complaint;
use App\Models\ViolationRecord;
use Filament\Resources\Pages\CreateRecord;

class CreateEscalation extends CreateRecord
{
    protected static string $resource = EscalationResource::class;

    /**
     * After creating an Escalation, advance the related target record's status.
     */
    protected function afterCreate(): void
    {
        $escalation = $this->record;

        if ($escalation->escalatable_type === Complaint::class || (!empty($escalation->complaint_id) && $escalation->escalatable_type !== ViolationRecord::class)) {
            $complaint = $escalation->complaint ?? Complaint::find($escalation->escalatable_id);
            $complaint?->update([
                'status' => 'escalated',
            ]);
        } elseif ($escalation->escalatable_type === ViolationRecord::class) {
            $violation = $escalation->violationRecord ?? ViolationRecord::find($escalation->escalatable_id);
            $violation?->update([
                'status' => 'court_filed',
            ]);
        }
    }
}
