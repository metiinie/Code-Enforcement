<?php

namespace App\Filament\Resources\AwarenessEngagementResource\Pages;

use App\Filament\Resources\AwarenessEngagementResource;
use App\Models\AwarenessEngagement;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;

class ViewAwarenessEngagement extends ViewRecord
{
    protected static string $resource = AwarenessEngagementResource::class;

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            // Submit action for Draft / Rejected
            Action::make('submit')
                ->label(__('Submit'))
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->visible(function (?AwarenessEngagement $record = null) {
                    $rec = $record ?? $this->getRecord();
                    return $rec &&
                        in_array($rec->status, ['draft', 'rejected']) && 
                        (auth()->id() === $rec->created_by || auth()->user()->hasAnyRole(['admin', 'super_admin']));
                })
                ->requiresConfirmation()
                ->action(function (?AwarenessEngagement $record = null) {
                    $rec = $record ?? $this->getRecord();
                    $rec->update([
                        'status' => 'submitted',
                        'rejection_note' => null,
                    ]);
                    Notification::make()->title(__('Logged and submitted for approval.'))->success()->send();
                }),

            // Approve action
            Action::make('approve')
                ->label(__('Approve'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(function (?AwarenessEngagement $record = null) {
                    $rec = $record ?? $this->getRecord();
                    return $rec &&
                        in_array($rec->status, ['submitted', 'draft']) && 
                        auth()->user()->hasAnyRole(['admin', 'woreda_coordinator', 'super_admin']);
                })
                ->requiresConfirmation()
                ->action(function (?AwarenessEngagement $record = null) {
                    $rec = $record ?? $this->getRecord();
                    $rec->update([
                        'status' => 'approved',
                        'approved_by' => auth()->id(),
                        'approved_at' => now(),
                    ]);
                    Notification::make()->title(__('Engagement record approved.'))->success()->send();
                }),

            // Reject action
            Action::make('reject')
                ->label(__('Reject'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(function (?AwarenessEngagement $record = null) {
                    $rec = $record ?? $this->getRecord();
                    return $rec &&
                        in_array($rec->status, ['submitted', 'draft']) && 
                        auth()->user()->hasAnyRole(['admin', 'woreda_coordinator', 'super_admin']);
                })
                ->form([
                    Forms\Components\Textarea::make('rejection_note')
                        ->label(__('Rejection Reason'))
                        ->required(),
                ])
                ->action(function (array $data, ?AwarenessEngagement $record = null) {
                    $rec = $record ?? $this->getRecord();
                    $rec->update([
                        'status' => 'rejected',
                        'rejection_note' => $data['rejection_note'],
                    ]);
                    Notification::make()->title(__('Record rejected and sent back.'))->danger()->send();
                }),

            EditAction::make()
                ->visible(function (?AwarenessEngagement $record = null) {
                    $rec = $record ?? $this->getRecord();
                    return $rec && AwarenessEngagementResource::canEdit($rec);
                }),

            \Filament\Actions\DeleteAction::make()
                ->visible(function (?AwarenessEngagement $record = null) {
                    $rec = $record ?? $this->getRecord();
                    return $rec && AwarenessEngagementResource::canDelete($rec);
                }),
        ];
    }
}
