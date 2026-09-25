<?php

namespace App\Filament\Resources\AwarenessEngagementResource\Pages;

use App\Filament\Resources\AwarenessEngagementResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditAwarenessEngagement extends EditRecord
{
    protected static string $resource = AwarenessEngagementResource::class;

    // Edit block removed to allow user to view and edit as requested

    public ?string $submissionStatus = null;

    /**
     * When field officers edit a draft, still enforce their ownership on save.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'paramilitary', 'field'])) {
            // Re-enforce created_by — cannot change ownership
            $data['created_by'] = $this->record->created_by ?: $user->id;
        }

        if ($this->submissionStatus) {
            $data['status'] = $this->submissionStatus;
            $data['rejection_note'] = null;
        } elseif ($this->record->status === 'rejected') {
            // If a rejected record is edited, revert it to draft
            $data['status'] = 'draft';
            $data['rejection_note'] = null;
        }

        return $data;
    }

    protected function getSavedNotification(): ?Notification
    {
        if (($this->record->status ?? null) === 'submitted') {
            return Notification::make()
                ->title(__('Engagement updated and submitted for approval.'))
                ->success();
        }

        return Notification::make()
            ->title(__('Saved'))
            ->success();
    }

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction()
                ->label(__('Save Changes')),
            \Filament\Actions\Action::make('saveAndSubmit')
                ->label(__('Save & Submit for Approval'))
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->visible(fn () => in_array($this->record->status, ['draft', 'rejected']))
                ->action(function () {
                    $this->submissionStatus = 'submitted';
                    $this->save();
                }),
            $this->getCancelFormAction(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make()->visible(fn ($record) => $record->trashed()),
            RestoreAction::make()->visible(fn ($record) => $record->trashed()),
        ];
    }
}
