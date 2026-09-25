<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use App\Models\SubCity;
use App\Models\Woreda;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\HasWizard;

class CreateEmployee extends CreateRecord
{
    use HasWizard;

    protected static string $resource = EmployeeResource::class;

    public function getMaxContentWidth(): \Filament\Support\Enums\Width|string|null
    {
        return 'full';
    }

    public function getSteps(): array
    {
        return EmployeeForm::getSteps();
    }

    protected function hasSkippableSteps(): bool
    {
        return true;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['sub_city_id']) && ! is_numeric($data['sub_city_id'])) {
            $data['sub_city_id'] = SubCity::where('name_en', $data['sub_city_id'])
                ->orWhere('name_am', $data['sub_city_id'])
                ->value('id') ?? $data['sub_city_id'];
        }

        if (isset($data['woreda_id'])) {
            $subCityId = $data['sub_city_id'] ?? null;
            if (! is_numeric($data['woreda_id'])) {
                $wq = Woreda::query();
                if ($subCityId && is_numeric($subCityId)) {
                    $wq->where('sub_city_id', $subCityId);
                }
                $data['woreda_id'] = $wq->where(function ($q) use ($data) {
                    $q->where('name_en', $data['woreda_id'])->orWhere('name_am', $data['woreda_id']);
                })->value('id') ?? $data['woreda_id'];
            } elseif ($subCityId && is_numeric($subCityId)) {
                $woreda = Woreda::find($data['woreda_id']);
                if ($woreda && $woreda->sub_city_id != $subCityId) {
                    $matching = Woreda::where('sub_city_id', $subCityId)
                        ->where('name_am', $woreda->name_am)
                        ->value('id');
                    if ($matching) {
                        $data['woreda_id'] = $matching;
                    }
                }
            }
        }

        return $data;
    }
}
