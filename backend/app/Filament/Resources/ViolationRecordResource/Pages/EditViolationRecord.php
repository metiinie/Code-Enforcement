<?php

namespace App\Filament\Resources\ViolationRecordResource\Pages;

use App\Filament\Resources\ViolationRecordResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditViolationRecord extends EditRecord
{
    protected static string $resource = ViolationRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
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

        return $data;
    }
}
