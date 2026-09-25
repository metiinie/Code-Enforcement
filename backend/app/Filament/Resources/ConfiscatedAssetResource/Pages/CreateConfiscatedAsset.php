<?php

namespace App\Filament\Resources\ConfiscatedAssetResource\Pages;

use App\Filament\Resources\ConfiscatedAssetResource;
use Filament\Resources\Pages\CreateRecord;

class CreateConfiscatedAsset extends CreateRecord
{
    protected static string $resource = ConfiscatedAssetResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Ensure seized_by is set if not provided
        if (empty($data['seized_by'])) {
            $data['seized_by'] = auth()->id();
        }

        // Auto-calculate transfer deadline for non-perishable items on handover
        if (! empty($data['handover_date']) && empty($data['transfer_deadline']) && empty($data['is_perishable'])) {
            $data['transfer_deadline'] = now()->addDays(3)->toDateString();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
