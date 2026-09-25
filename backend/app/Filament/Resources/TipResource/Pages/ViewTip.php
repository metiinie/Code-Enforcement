<?php

namespace App\Filament\Resources\TipResource\Pages;

use App\Filament\Resources\TipResource;
use App\Models\Tip;
use App\Models\User;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewTip extends ViewRecord
{
    protected static string $resource = TipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('verify')
                ->label('Verify')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->form([
                    Forms\Components\Textarea::make('comment')
                        ->label('Verification Notes (Optional)')
                        ->placeholder('e.g. Confirmed with local sources; photo evidence is valid.')
                        ->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    /** @var Tip $record */
                    $record = $this->getRecord();
                    $record->update([
                        'status' => Tip::STATUS_VERIFIED,
                        'sub_city_notes' => filled($data['comment'] ?? null)
                            ? trim(($record->sub_city_notes ? $record->sub_city_notes . "\n\n" : '') . '[Verified by Woreda Coordinator]: ' . $data['comment'])
                            : $record->sub_city_notes,
                    ]);

                    Notification::make()->title("Tip #{$record->tip_number} verified successfully")->success()->send();
                })
                ->visible(fn (): bool => $this->getRecord()->tip_source !== Tip::SOURCE_CALL_CENTER 
                    && in_array($this->getRecord()->status, [Tip::STATUS_PENDING, Tip::STATUS_INVESTIGATING], true) 
                    && (auth()->user()?->can('verify_tips') || auth()->user()?->hasAnyRole(['admin', 'super_admin']))),

            Actions\Action::make('reject')
                ->label('Reject / False')
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->form([
                    Forms\Components\Textarea::make('comment')
                        ->label('Rejection Reason')
                        ->placeholder('e.g. Evidence does not match reported location or no violation found.')
                        ->required()
                        ->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    /** @var Tip $record */
                    $record = $this->getRecord();
                    $record->update([
                        'status' => Tip::STATUS_FALSE_REPORT,
                        'sub_city_notes' => trim(($record->sub_city_notes ? $record->sub_city_notes . "\n\n" : '') . '[Rejected as False Report]: ' . $data['comment']),
                    ]);

                    Notification::make()->title("Tip #{$record->tip_number} marked as false report")->warning()->send();
                })
                ->visible(fn (): bool => $this->getRecord()->tip_source !== Tip::SOURCE_CALL_CENTER 
                    && in_array($this->getRecord()->status, [Tip::STATUS_PENDING, Tip::STATUS_INVESTIGATING], true) 
                    && (auth()->user()?->can('verify_tips') || auth()->user()?->hasAnyRole(['admin', 'super_admin']))),

            Actions\Action::make('assign')
                ->label('Assign')
                ->icon('heroicon-o-user-plus')
                ->color('success')
                ->form([
                    Forms\Components\Select::make('assigned_to')
                        ->label('Assign to Field Patrol / Officer')
                        ->options(fn () => TipResource::getAssignableOfficers($this->getRecord()))
                        ->searchable()
                        ->required(),
                    Forms\Components\Textarea::make('comment')
                        ->label('Patrol Instructions / Assignment Note')
                        ->placeholder('e.g. Inspect the site immediately, take photographic evidence, and issue warning or penalty.')
                        ->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    /** @var Tip $record */
                    $record = $this->getRecord();
                    $record->update([
                        'assigned_to' => $data['assigned_to'],
                        'status' => Tip::STATUS_INVESTIGATING,
                        'supervisor_comment' => $data['comment'] ?? $record->supervisor_comment,
                        'supervisor_reviewed_at' => now(),
                    ]);

                    $assignedUser = User::find($data['assigned_to']);
                    $officerName = $assignedUser?->name ?? 'officer';
                    Notification::make()->title("Tip #{$record->tip_number} assigned to {$officerName}")->success()->send();
                })
                ->visible(fn (): bool => TipResource::canRunAssignAction($this->getRecord())),

            Actions\Action::make('update_investigation')
                ->label('Update Investigation')
                ->color('warning')
                ->icon('heroicon-o-clipboard-document-check')
                ->form([
                    Forms\Components\Select::make('investigation_status')
                        ->label('Update Investigation Status')
                        ->options(fn () => TipResource::getInvestigationStatusOptions($this->getRecord(), auth()->user()))
                        ->required(),
                    Forms\Components\Textarea::make('sub_city_notes')
                        ->label('Investigation Findings / Operational Notes')
                        ->placeholder('Describe field findings, actions taken, violations discovered, or reasons for escalation/closure.')
                        ->maxLength(4000),
                    Forms\Components\FileUpload::make('attachments')
                        ->label('Inspection Photos & Documents')
                        ->multiple()
                        ->disk('public')
                        ->directory('case-updates')
                        ->maxSize(10240)
                        ->downloadable()
                        ->openable()
                        ->columnSpanFull(),
                ])
                ->action(function (array $data): void {
                    /** @var Tip $record */
                    $record = $this->getRecord();
                    if ($data['investigation_status'] === Tip::STATUS_DISPATCHED) {
                        $data['dispatch_to'] = 'woreda';
                    }

                    app(\App\Services\TipWorkflowService::class)->updateInvestigation($record, $data, auth()->user());

                    Notification::make()->title('Investigation status updated')->success()->send();
                })
                ->visible(fn (): bool => $this->getRecord()->tip_source === Tip::SOURCE_CALL_CENTER && (auth()->user()?->hasAnyRole(['admin', 'super_admin', 'supervisor', 'woreda_coordinator', 'field_officer', 'enforcement_officer', 'call_center_manager']))),

            Actions\Action::make('back')
                ->label('Back to List')
                ->url(TipResource::getUrl('index'))
                ->icon('heroicon-o-arrow-left'),
        ];
    }
}

