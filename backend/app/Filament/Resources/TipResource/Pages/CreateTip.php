<?php

namespace App\Filament\Resources\TipResource\Pages;

use App\Filament\Resources\TipResource;
use App\Models\Tip;
use Filament\Resources\Pages\CreateRecord;

class CreateTip extends CreateRecord
{
    protected static string $resource = TipResource::class;

    public function getTitle(): string
    {
        return __('አዲስ ጥቆማ መዝግብ (Record Call Tip)');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tip_source'] = Tip::SOURCE_CALL_CENTER;
        $data['created_by'] = auth()->id();
        $data['status'] = Tip::STATUS_PENDING_SUPERVISOR_REVIEW;

        if (empty($data['location'])) {
            $locationParts = array_filter([
                $data['sub_city'] ?? null,
                isset($data['woreda']) ? 'Woreda ' . $data['woreda'] : null,
                $data['unique_place'] ?? null,
            ]);
            $data['location'] = !empty($locationParts) ? implode(', ', $locationParts) : 'Bole, Woreda 1';
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
