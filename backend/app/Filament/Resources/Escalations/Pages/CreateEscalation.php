<?php

namespace App\Filament\Resources\Escalations\Pages;

use App\Filament\Resources\EscalationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEscalation extends CreateRecord
{
    protected static string $resource = EscalationResource::class;

    /**
     * After creating an Escalation, sync the related Complaint:
     * set its status = 'escalated'.
     */
    protected function afterCreate(): void
    {
        $escalation = $this->record;

        if ($escalation->complaint_id) {
            $escalation->complaint()->update([
                'status' => 'escalated',
            ]);
        }
    }
}
