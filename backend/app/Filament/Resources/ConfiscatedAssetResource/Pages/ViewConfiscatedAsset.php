<?php

namespace App\Filament\Resources\ConfiscatedAssetResource\Pages;

use App\Filament\Resources\ConfiscatedAssetResource;
use App\Models\ConfiscatedAsset;
use App\Models\SubCity;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Set;

class ViewConfiscatedAsset extends ViewRecord
{
    protected static string $resource = ConfiscatedAssetResource::class;

    protected function getHeaderActions(): array
    {
        $user = auth()->user();
        $canManage = $user && (
            $user->hasAnyRole(['admin', 'super_admin'])
            || $user->can('manage_confiscated_assets')
            || $user->can('manage_penalty_action')
        );

        return array_filter([
            EditAction::make()
                ->visible(fn () => $canManage || ($user?->can('seize_assets') && $this->getRecord()->seized_by === $user?->id)),

            // Activity 2: Handover action
            $this->getRecord()->status === 'seized' && $canManage
                ? Action::make('hand_over')
                    ->label(__('Hand Over Asset'))
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('received_by')
                            ->label(__('Received By (Asset Manager / Storekeeper)'))
                            ->options(fn () => User::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $this->getRecord()->markHandedOver($data['received_by']);
                        Notification::make()->title(__('Asset handed over successfully'))->success()->send();
                        $this->refreshFormData(['status', 'handover_date', 'received_by', 'transfer_deadline']);
                    })
                : null,

            // Activity 3: Estimate action
            $this->getRecord()->status === 'handed_over' && $canManage
                ? Action::make('estimate')
                    ->label(__('Record Estimation'))
                    ->icon('heroicon-o-calculator')
                    ->color('info')
                    ->form([
                        Forms\Components\TextInput::make('estimated_value')
                            ->label(__('Estimated Market Value (Birr)'))
                            ->numeric()
                            ->prefix('ETB')
                            ->minValue(0)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $this->getRecord()->recordEstimation((float) $data['estimated_value']);
                        Notification::make()->title(__('Asset estimated at ETB ' . number_format($data['estimated_value'], 2)))->success()->send();
                        $this->refreshFormData(['status', 'estimated_value', 'estimation_date']);
                    })
                : null,

            // Activity 4: Transfer action
            $this->getRecord()->status === 'estimated' && $canManage
                ? Action::make('transfer')
                    ->label(__('Transfer to Sub City'))
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->form([
                        Forms\Components\Select::make('sub_city_id')
                            ->label(__('Transfer to Sub City Depot'))
                            ->options(SubCity::pluck('name_am', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $this->getRecord()->markTransferred($data['sub_city_id']);
                        Notification::make()->title(__('Asset transferred to sub-city depot'))->success()->send();
                        $this->refreshFormData(['status', 'transferred_date', 'transferred_to_sub_city_id']);
                    })
                : null,

            // Activity 5: Sell action
            $this->getRecord()->status === 'transferred' && $canManage
                ? Action::make('sell')
                    ->label(__('Record Sale'))
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('sold_amount')
                            ->label(__('Sale Price (Birr)'))
                            ->numeric()
                            ->prefix('ETB')
                            ->minValue(0.01)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $this->getRecord()->recordSale((float) $data['sold_amount']);
                        Notification::make()
                            ->title(__('Sale recorded: ETB ' . number_format($data['sold_amount'], 2)))
                            ->body(__('Authority 60%: ETB ' . number_format($data['sold_amount'] * 0.60, 2) . ' | City 40%: ETB ' . number_format($data['sold_amount'] * 0.40, 2)))
                            ->success()
                            ->send();
                        $this->refreshFormData(['status', 'sold_amount', 'sold_date', 'authority_share', 'city_finance_share']);
                    })
                    ->requiresConfirmation()
                    ->modalHeading(__('Record Asset Sale'))
                    ->modalDescription(__('This action is irreversible. Revenue split: 60% Authority / 40% City Finance per Regulation 150/2023 Art. 28.'))
                : null,

            // Activity 6: Dispose action
            in_array($this->getRecord()->status, ['estimated', 'transferred']) && $canManage
                ? Action::make('dispose')
                    ->label(__('Dispose'))
                    ->icon('heroicon-o-trash')
                    ->color('gray')
                    ->form([
                        Forms\Components\TextInput::make('disposal_reason')
                            ->label(__('Disposal Reason / Method'))
                            ->required()
                            ->maxLength(255),
                    ])
                    ->action(function (array $data): void {
                        $this->getRecord()->recordDisposal($data['disposal_reason']);
                        Notification::make()->title(__('Asset marked as disposed'))->success()->send();
                        $this->refreshFormData(['status', 'disposed_date', 'disposal_reason']);
                    })
                    ->requiresConfirmation()
                    ->modalHeading(__('Dispose Asset'))
                    ->modalDescription(__('This will permanently mark this asset as disposed.'))
                : null,

            DeleteAction::make()
                ->visible(fn () => $user?->hasAnyRole(['admin', 'super_admin'])),
        ]);
    }
}
