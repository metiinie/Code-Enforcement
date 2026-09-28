<?php

namespace App\Filament\Resources\ComplaintResource\Pages;

use App\Filament\Resources\ComplaintResource;
use App\Models\Complaint;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ViewRecord;

class ViewComplaint extends ViewRecord
{
    protected static string $resource = ComplaintResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('assign')
                ->label('Assign')
                ->icon('heroicon-o-user-plus')
                ->color('success')
                ->form(fn () => ComplaintResource::getAssignFormSchema($this->getRecord()))
                ->action(function (array $data): void {
                    /** @var Complaint $record */
                    $record = $this->getRecord();
                    ComplaintResource::assignComplaint($record, $data);
                })
                ->visible(fn (): bool => ComplaintResource::canAssignComplaint($this->getRecord())),

            Actions\Action::make('reassign')
                ->label('Reassign')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->modalHeading(fn () => "Reassign Complaint #{$this->getRecord()->ticket_number}")
                ->modalDescription(fn () => "⚠️ Currently assigned to " . ($this->getRecord()->assignedTo?->name ?? 'an officer') . ". Selecting a new officer will transfer investigation responsibility.")
                ->modalSubmitActionLabel('Confirm Reassignment')
                ->form(fn () => ComplaintResource::getAssignFormSchema($this->getRecord(), isReassignment: true))
                ->action(function (array $data): void {
                    /** @var Complaint $record */
                    $record = $this->getRecord();
                    ComplaintResource::assignComplaint($record, $data);
                })
                ->visible(fn (): bool => ComplaintResource::canReassignComplaint($this->getRecord())),

            Actions\Action::make('update_status')
                ->label('Update Status')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->form([
                    Forms\Components\Select::make('status')
                        ->label('New Case Status')
                        ->options([
                            'in_progress' => 'In Progress (በምርመራ ሂደት ላይ)',
                            'resolved'    => 'Resolved (እልባት አግኝቷል)',
                            'closed'      => 'Closed (የተዘጋ)',
                        ])
                        ->required(),
                    Forms\Components\Textarea::make('resolution_summary')
                        ->label('Resolution / Status Update Notes')
                        ->placeholder('Document actions taken, findings, penalties issued, or reasons for closure.')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    /** @var Complaint $record */
                    $record = $this->getRecord();
                    ComplaintResource::updateComplaintStatus($record, $data);
                })
                ->visible(fn (): bool => in_array($this->getRecord()->status, ['assigned', 'in_progress', 'under_review', 'investigating', 'pending'], true)),

            Actions\Action::make('send_survey')
                ->label('Send Survey')
                ->icon('heroicon-o-star')
                ->color('success')
                ->modalHeading('Send Citizen Satisfaction Survey')
                ->modalDescription('Dispatch a satisfaction feedback survey to the complainant following case resolution.')
                ->modalSubmitActionLabel('Dispatch Survey')
                ->form(fn () => ComplaintResource::getSurveyFormSchema($this->getRecord()))
                ->action(function (array $data): void {
                    /** @var Complaint $record */
                    $record = $this->getRecord();
                    ComplaintResource::dispatchSurvey($record, $data);
                })
                ->visible(fn (): bool => ComplaintResource::canSendSurvey($this->getRecord())),

            Actions\Action::make('print')
                ->label('Print')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn (): string => url('/complaint/print/' . $this->getRecord()->id))
                ->openUrlInNewTab(),

            Actions\Action::make('back')
                ->label('Back to List')
                ->url(ComplaintResource::getUrl('index'))
                ->icon('heroicon-o-arrow-left'),
        ];
    }
}
