<?php

namespace App\Filament\Resources\ViolationRecordResource\Pages;

use App\Filament\Resources\ViolationRecordResource;
use Filament\Resources\Pages\CreateRecord;

class CreateViolationRecord extends CreateRecord
{
    protected static string $resource = ViolationRecordResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Ensure sub_city_id and woreda_id are numeric IDs
        if (isset($data['sub_city_id']) && ! is_numeric($data['sub_city_id'])) {
            $data['sub_city_id'] = \App\Models\SubCity::where('name_en', $data['sub_city_id'])
                ->orWhere('name_am', $data['sub_city_id'])
                ->value('id') ?? $data['sub_city_id'];
        }

        if (isset($data['woreda_id']) && ! is_numeric($data['woreda_id'])) {
            $subCityId = $data['sub_city_id'] ?? null;
            $wq = \App\Models\Woreda::query();
            if ($subCityId && is_numeric($subCityId)) {
                $wq->where('sub_city_id', $subCityId);
            }
            $data['woreda_id'] = $wq->where(function ($q) use ($data) {
                $q->where('name_en', $data['woreda_id'])->orWhere('name_am', $data['woreda_id']);
            })->value('id') ?? $data['woreda_id'];
        }

        // Auto-calculate repeat offense count
        if (isset($data['violator_id'])) {
            $data['repeat_offense_count'] = \App\Models\ViolationRecord::where('violator_id', $data['violator_id'])->count();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
