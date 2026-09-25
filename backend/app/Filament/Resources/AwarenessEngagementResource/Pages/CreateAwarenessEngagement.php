<?php

namespace App\Filament\Resources\AwarenessEngagementResource\Pages;

use App\Filament\Resources\AwarenessEngagementResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Livewire\Attributes\On;

class CreateAwarenessEngagement extends CreateRecord
{
    protected static string $resource = AwarenessEngagementResource::class;

    public ?string $submissionStatus = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        if ($this->submissionStatus) {
            $data['status'] = $this->submissionStatus;
        }
        return $data;
    }

    protected function getCreatedNotification(): ?Notification
    {
        if (($this->record->status ?? null) === 'submitted') {
            return Notification::make()
                ->title(__('Engagement logged and submitted for approval.'))
                ->body(__('Your entry has been sent for administrative review.'))
                ->success();
        }

        return Notification::make()
            ->title(__('Engagement logged as draft.'))
            ->body(__('You can review your entry before submitting it for approval.'))
            ->success();
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()
                ->label(__('Save as Draft'))
                ->color('gray'),
            \Filament\Actions\Action::make('createAndSubmit')
                ->label(__('Create & Submit for Approval'))
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->action(function () {
                    $this->submissionStatus = 'submitted';
                    $this->create();
                }),
            $this->getCancelFormAction(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
