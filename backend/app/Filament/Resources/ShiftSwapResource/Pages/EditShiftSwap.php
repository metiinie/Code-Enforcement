<?php

namespace App\Filament\Resources\ShiftSwapResource\Pages;

use App\Filament\Resources\ShiftSwapResource;
use Filament\Resources\Pages\EditRecord;

class EditShiftSwap extends EditRecord
{
    protected static string $resource = ShiftSwapResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (in_array($data['status'] ?? '', ['approved', 'rejected']) && empty($data['approved_by'])) {
            $data['approved_by'] = auth()->id();
        }

        return $data;
    }
}
