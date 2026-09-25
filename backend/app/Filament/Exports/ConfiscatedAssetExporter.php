<?php

namespace App\Filament\Exports;

use App\Models\ConfiscatedAsset;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class ConfiscatedAssetExporter extends Exporter
{
    protected static ?string $model = ConfiscatedAsset::class;

    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with([
            'violationRecord',
            'violationRecord.violator',
            'seizedByUser',
            'receivedByUser',
            'transferredToSubCity',
        ]);
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('Asset ID'),
            ExportColumn::make('seizure_receipt_number')->label('Receipt Number'),
            ExportColumn::make('description')->label('Description'),
            ExportColumn::make('quantity')->label('Qty'),
            ExportColumn::make('unit')->label('Unit'),
            ExportColumn::make('is_perishable')->label('Perishable'),
            ExportColumn::make('status')->label('Status'),
            ExportColumn::make('seized_date')->label('Seized Date'),
            ExportColumn::make('seizedByUser.name')->label('Seized By'),
            ExportColumn::make('handover_date')->label('Handover Date'),
            ExportColumn::make('receivedByUser.name')->label('Received By'),
            ExportColumn::make('estimated_value')->label('Estimated Value (ETB)'),
            ExportColumn::make('estimation_date')->label('Estimation Date'),
            ExportColumn::make('transferred_date')->label('Transferred Date'),
            ExportColumn::make('transferredToSubCity.name_am')->label('Transferred To Sub City'),
            ExportColumn::make('transfer_deadline')->label('Transfer Deadline'),
            ExportColumn::make('sold_amount')->label('Sold Amount (ETB)'),
            ExportColumn::make('sold_date')->label('Sold Date'),
            ExportColumn::make('authority_share')->label('Authority Share 60% (ETB)'),
            ExportColumn::make('city_finance_share')->label('City Finance Share 40% (ETB)'),
            ExportColumn::make('disposed_date')->label('Disposed Date'),
            ExportColumn::make('disposal_reason')->label('Disposal Reason'),
            ExportColumn::make('violationRecord.id')->label('Violation Record ID'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $count = number_format($export->successful_rows);

        return "Confiscated assets inventory export completed: {$count} rows exported.";
    }
}
