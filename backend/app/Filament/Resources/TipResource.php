<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TipResource\Pages;
use App\Models\Tip;
use App\Models\User;
use App\Services\TipWorkflowService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TipResource extends Resource
{
    protected static ?string $model = Tip::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-phone-arrow-up-right';
    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Case Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Tips');
    }

    public static function getModelLabel(): string
    {
        return __('Tip');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Tips');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Record New Tip')
                ->schema([
                    Forms\Components\Select::make('tip_type')
                        ->label('Type of Illegal Activity')
                        ->options(Tip::getTipTypeOptions())
                        ->required()
                        ->reactive(),
                    Forms\Components\TextInput::make('tip_type_other')
                        ->label('Please Specify Type')
                        ->maxLength(255)
                        ->visible(fn ($get) => $get('tip_type') === 'other')
                        ->required(fn ($get) => $get('tip_type') === 'other'),
                    Forms\Components\Select::make('urgency_level')
                        ->label('Urgency Level')
                        ->options(Tip::getUrgencyOptions())
                        ->required()
                        ->default('medium'),
                    Forms\Components\Textarea::make('description')
                        ->required()
                        ->rows(6)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                    Grid::make(2)
                        ->schema([
                            Forms\Components\TextInput::make('caller_name')
                                ->label('Caller Name')
                                ->maxLength(255),
                            Forms\Components\TextInput::make('caller_phone')
                                ->label('Caller Phone')
                                ->maxLength(30),
                        ]),
                    Forms\Components\TextInput::make('unique_place')
                        ->label('Unique Place (ልዩ መጠርያ)')
                        ->maxLength(255),
                    Forms\Components\TextInput::make('location')
                        ->label('Specific Location / አድራሻ')
                        ->placeholder('e.g. Near Bole Medhanealem Church, Behind Edna Mall')
                        ->maxLength(500)
                        ->columnSpanFull(),
                    Grid::make(3)
                        ->schema([
                            Forms\Components\Select::make('sub_city')
                                ->options(Tip::getAddisAbabaSubCities())
                                ->required()
                                ->searchable(),
                            Forms\Components\Select::make('woreda')
                                ->options(Tip::getWoredaOptions())
                                ->required(),
                            Forms\Components\Placeholder::make('date_time')
                                ->label('Date & Time')
                                ->content(now()->format('Y-m-d H:i:s')),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordClasses(fn (Tip $record) => match ($record->status) {
                Tip::STATUS_PENDING, Tip::STATUS_SUBMITTED => 'bg-gray-50/50 dark:bg-gray-900/50',
                Tip::STATUS_DISPATCHED => 'bg-green-50/50 dark:bg-green-900/50',
                Tip::STATUS_UNDER_INVESTIGATION, Tip::STATUS_INVESTIGATING => 'bg-yellow-50/50 dark:bg-yellow-900/50',
                Tip::STATUS_CLOSED => 'bg-blue-50/50 dark:bg-blue-900/50',
                Tip::STATUS_ESCALATED_TO_HEAD_OFFICE => 'bg-amber-50/50 dark:bg-amber-900/50',
                Tip::STATUS_REJECTED, Tip::STATUS_FALSE_REPORT => 'bg-red-50/50 dark:bg-red-900/50',
                default => null,
            })
            ->columns([
                Tables\Columns\TextColumn::make('tip_number')
                    ->label('Tip #')
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tip_source')
                    ->label('Source')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === Tip::SOURCE_CALL_CENTER ? 'Call Center' : 'Public'),
                Tables\Columns\TextColumn::make('tip_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? (Tip::getTipTypeOptions()[$state] ?? $state) : '-'),
                Tables\Columns\TextColumn::make('urgency_level')
                    ->label('Urgency')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'low' => 'secondary',
                        'medium' => 'info',
                        'high' => 'warning',
                        'immediate' => 'danger',
                        default => 'secondary',
                    })
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? ucfirst($state) : '-'),
                Tables\Columns\TextColumn::make('caller_name')
                    ->label('Caller')
                    ->searchable()
                    ->placeholder('Not provided'),
                Tables\Columns\TextColumn::make('sub_city')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('woreda')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? 'Woreda ' . $state : '-'),
                Tables\Columns\ImageColumn::make('evidence_photos')
                    ->label('Evidence Photos')
                    ->disk('public')
                    ->circular()
                    ->stacked()
                    ->limit(3)
                    ->limitedRemainingText()
                    ->getStateUsing(function (Tip $record): ?array {
                        if (empty($record->evidence_files) || !is_array($record->evidence_files)) {
                            return null;
                        }
                        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];
                        $images = array_filter($record->evidence_files, function ($path) use ($imageExts) {
                            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                            return in_array($ext, $imageExts, true);
                        });
                        return !empty($images) ? array_values($images) : null;
                    })
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('evidence_summary')
                    ->label('Evidence')
                    ->badge()
                    ->color(fn (Tip $record): string => !empty($record->evidence_files) ? 'success' : (filled($record->evidence_description) ? 'info' : 'gray'))
                    ->getStateUsing(function (Tip $record): string {
                        $files = $record->evidence_files ?? [];
                        $count = is_array($files) ? count($files) : 0;
                        if ($count === 0 && !filled($record->evidence_description)) {
                            return 'None';
                        }
                        $parts = [];
                        if ($count > 0) {
                            $parts[] = "{$count} File" . ($count > 1 ? 's' : '');
                        }
                        if (filled($record->evidence_description)) {
                            $parts[] = 'Note';
                        }
                        return implode(' + ', $parts);
                    })
                    ->icon(fn (Tip $record): ?string => !empty($record->evidence_files) ? 'heroicon-o-paper-clip' : null)
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => Tip::getStatusColors()[$state] ?? 'secondary')
                    ->formatStateUsing(fn (string $state): string => Tip::getStatusLabels()[$state] ?? str($state)->replace('_', ' ')->title()->toString()),
                Tables\Columns\TextColumn::make('createdBy.name')
                    ->label('Recorded By')
                    ->default('Portal/Public'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('tip_source')
                    ->options([
                        Tip::SOURCE_CALL_CENTER => 'Call Center',
                        Tip::SOURCE_PUBLIC => 'Public',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options(Tip::getStatusLabels()),
                Tables\Filters\SelectFilter::make('sub_city')
                    ->options(Tip::getAddisAbabaSubCities()),
                Tables\Filters\Filter::make('my_queue')
                    ->label('My Queue')
                    ->query(function (Builder $query): Builder {
                        $user = auth()->user();
                        if (! $user) {
                            return $query->whereRaw('1 = 0');
                        }

                        if ($user->can('manage_call_tip_workflow') || $user->hasAnyRole(['admin', 'super_admin'])) {
                            return $query->where('tip_source', Tip::SOURCE_CALL_CENTER);
                        }

                        $subCityValues = \App\Helpers\JurisdictionHelper::getSubCityValues($user);
                        $woredaValues = \App\Helpers\JurisdictionHelper::getWoredaValues($user);

                        $query->where('tip_source', Tip::SOURCE_CALL_CENTER)
                              ->where(function ($q) use ($user, $subCityValues, $woredaValues) {
                                  if ($user->can('view_own_call_tips')) {
                                      $q->orWhere('created_by', $user->id);
                                  }
                                  if ($user->can('review_supervisor_call_tips')) {
                                      $q->orWhere('status', Tip::STATUS_PENDING_SUPERVISOR_REVIEW);
                                  }
                                  if ($user->can('review_director_call_tips')) {
                                      $q->orWhereIn('status', static::directorQueueStatuses());
                                  }
                                  if ($user->can('manage_sub_city_call_tips') && !empty($subCityValues)) {
                                      $q->orWhereIn('sub_city', $subCityValues);
                                  }
                                  if ($user->can('manage_woreda_call_tips') && !empty($subCityValues) && !empty($woredaValues)) {
                                      $q->orWhere(function($subQ) use ($subCityValues, $woredaValues) {
                                          $subQ->whereIn('sub_city', $subCityValues)->whereIn('woreda', $woredaValues);
                                      });
                                  }
                              });

                        return $query;
                    })
                    ->toggle(),
            ])
            ->actions([
                ViewAction::make()
                    ->label('View'),

                Action::make('supervisor_approve')
                    ->label('Approve')
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Supervisor Comment')
                            ->maxLength(2000),
                    ])
                    ->action(function (Tip $record, array $data): void {
                        app(TipWorkflowService::class)->reviewBySupervisor($record, 'approve', $data['comment'] ?? null);

                        Notification::make()->title('Tip forwarded to director review')->success()->send();
                    })
                    ->visible(fn (Tip $record): bool => static::canRunSupervisorAction($record)),

                Action::make('supervisor_reject')
                    ->label('Reject')
                    ->color('danger')
                    ->icon('heroicon-o-x-mark')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Supervisor Comment')
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->action(function (Tip $record, array $data): void {
                        app(TipWorkflowService::class)->reviewBySupervisor($record, 'reject', $data['comment']);

                        Notification::make()->title('Tip rejected by supervisor')->danger()->send();
                    })
                    ->visible(fn (Tip $record): bool => static::canRunSupervisorAction($record)),

                Action::make('director_approve')
                    ->label('Dispatch')
                    ->color('success')
                    ->icon('heroicon-o-paper-airplane')
                    ->form([
                        Forms\Components\Radio::make('dispatch_to')
                            ->label('Dispatch To')
                            ->options(function (Tip $record) {
                                return [
                                    'sub_city' => "Sub City Office ({$record->sub_city})",
                                    'woreda' => "Woreda Office (Woreda {$record->woreda})",
                                ];
                            })
                            ->default('sub_city')
                            ->required(),
                        Forms\Components\Textarea::make('comment')
                            ->label('Director Comment')
                            ->maxLength(2000),
                    ])
                    ->action(function (Tip $record, array $data): void {
                        app(TipWorkflowService::class)->reviewByDirector($record, 'approve', $data['comment'] ?? null, $data['dispatch_to']);

                        $target = $data['dispatch_to'] === 'sub_city' ? "the sub-city office" : "Woreda {$record->woreda} office";
                        Notification::make()->title("Tip dispatched to {$target}")->success()->send();
                    })
                    ->visible(fn (Tip $record): bool => static::canRunDirectorAction($record)),

                Action::make('director_reject')
                    ->label('Reject')
                    ->color('danger')
                    ->icon('heroicon-o-no-symbol')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Director Comment')
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->action(function (Tip $record, array $data): void {
                        app(TipWorkflowService::class)->reviewByDirector($record, 'reject', $data['comment']);

                        Notification::make()->title('Tip rejected by director')->danger()->send();
                    })
                    ->visible(fn (Tip $record): bool => static::canRunDirectorAction($record)),

                Action::make('director_investigate')
                    ->label('Investigate')
                    ->color('warning')
                    ->icon('heroicon-o-magnifying-glass-circle')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Director Investigation Note')
                            ->maxLength(2000),
                    ])
                    ->action(function (Tip $record, array $data): void {
                        app(TipWorkflowService::class)->investigateByDirector($record, $data['comment'] ?? null);

                        Notification::make()->title('Tip marked for head office investigation')->success()->send();
                    })
                    ->visible(fn (Tip $record): bool => static::canRunDirectorAction($record)),

                Action::make('update_investigation')
                    ->label('Update Investigation')
                    ->color('warning')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->form([
                        Forms\Components\Select::make('investigation_status')
                            ->label('Update Investigation Status')
                            ->options(fn (Tip $record) => static::getInvestigationStatusOptions($record, auth()->user()))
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
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'text/plain',
                            ])
                            ->maxSize(10240)
                            ->downloadable()
                            ->openable()
                            ->columnSpanFull(),
                    ])
                    ->action(function (Tip $record, array $data): void {
                        if ($data['investigation_status'] === Tip::STATUS_DISPATCHED) {
                            $data['dispatch_to'] = 'woreda';
                        }
                        
                        app(TipWorkflowService::class)->updateInvestigation($record, $data, auth()->user());

                        Notification::make()->title('Investigation status updated')->success()->send();
                    })
                    ->visible(fn (Tip $record): bool => static::canRunInvestigationAction($record)),

                Action::make('view_evidence')
                    ->label('Evidence')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->modalHeading(fn (Tip $record) => "Evidence & Media for Tip #{$record->tip_number}")
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->infolist(fn (Tip $record) => [
                        \Filament\Infolists\Components\TextEntry::make('evidence_description')
                            ->label('Evidence Description')
                            ->placeholder('No written evidence description')
                            ->default($record->evidence_description),
                        \Filament\Infolists\Components\TextEntry::make('evidence_media_preview')
                            ->label('Attached Files')
                            ->state(fn () => static::renderEvidenceHtml($record))
                            ->html()
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (Tip $record): bool => !empty($record->evidence_files) || filled($record->evidence_description)),

                Action::make('assign')
                    ->label('Assign')
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->form([
                        Forms\Components\Select::make('assigned_to')
                            ->label('Assign to Field Patrol / Officer')
                            ->options(function (Tip $record) {
                                return static::getAssignableOfficers($record);
                            })
                            ->searchable()
                            ->required(),
                        Forms\Components\Textarea::make('comment')
                            ->label('Patrol Instructions / Assignment Note')
                            ->placeholder('e.g. Inspect the site immediately, take photographic evidence, and issue warning or penalty.')
                            ->maxLength(2000),
                    ])
                    ->action(function (Tip $record, array $data): void {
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
                    ->visible(fn (Tip $record): bool => static::canRunAssignAction($record)),

                Action::make('verify')
                    ->label('Verify')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Verification Notes (Optional)')
                            ->placeholder('e.g. Confirmed with local sources; photo evidence is valid.')
                            ->maxLength(2000),
                    ])
                    ->action(function (Tip $record, array $data): void {
                        $record->update([
                            'status' => Tip::STATUS_VERIFIED,
                            'sub_city_notes' => filled($data['comment'] ?? null)
                                ? trim(($record->sub_city_notes ? $record->sub_city_notes . "\n\n" : '') . '[Verified by Woreda Coordinator]: ' . $data['comment'])
                                : $record->sub_city_notes,
                        ]);

                        Notification::make()->title("Tip #{$record->tip_number} verified successfully")->success()->send();
                    })
                    ->visible(fn (Tip $record): bool => $record->tip_source !== Tip::SOURCE_CALL_CENTER && in_array($record->status, [Tip::STATUS_PENDING, Tip::STATUS_INVESTIGATING], true) && (auth()->user()?->can('verify_tips') || static::isAdmin())),

                Action::make('reject_public_tip')
                    ->label('Reject / False')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('comment')
                            ->label('Rejection Reason')
                            ->placeholder('e.g. Evidence does not match reported location or no violation found.')
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->action(function (Tip $record, array $data): void {
                        $record->update([
                            'status' => Tip::STATUS_FALSE_REPORT,
                            'sub_city_notes' => trim(($record->sub_city_notes ? $record->sub_city_notes . "\n\n" : '') . '[Rejected as False Report]: ' . $data['comment']),
                        ]);

                        Notification::make()->title("Tip #{$record->tip_number} marked as false report")->warning()->send();
                    })
                    ->visible(fn (Tip $record): bool => $record->tip_source !== Tip::SOURCE_CALL_CENTER && in_array($record->status, [Tip::STATUS_PENDING, Tip::STATUS_INVESTIGATING], true) && (auth()->user()?->can('verify_tips') || static::isAdmin())),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => static::isAdmin()),
                ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->schema([
            \Filament\Schemas\Components\Section::make('Tip Summary')
                ->schema([
                    \Filament\Schemas\Components\Grid::make(3)
                        ->schema([
                            \Filament\Infolists\Components\TextEntry::make('tip_number')->label('Tip Number'),
                            \Filament\Infolists\Components\TextEntry::make('tip_source')
                                ->label('Source')
                                ->formatStateUsing(fn (string $state): string => $state === Tip::SOURCE_CALL_CENTER ? 'Call Center' : 'Public'),
                            \Filament\Infolists\Components\TextEntry::make('status')
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => Tip::getStatusLabels()[$state] ?? str($state)->replace('_', ' ')->title()->toString()),
                        ]),
                    \Filament\Infolists\Components\TextEntry::make('tip_type')
                        ->label('Type')
                        ->formatStateUsing(fn (?string $state): string => filled($state) ? (Tip::getTipTypeOptions()[$state] ?? $state) : '-'),
                    \Filament\Infolists\Components\TextEntry::make('urgency_level')
                        ->label('Urgency')
                        ->formatStateUsing(fn (?string $state): string => filled($state) ? ucfirst($state) : '-'),
                    \Filament\Infolists\Components\TextEntry::make('description')
                        ->markdown()
                        ->columnSpanFull(),
                ]),
            \Filament\Schemas\Components\Section::make('Caller & Location')
                ->schema([
                    \Filament\Schemas\Components\Grid::make(2)
                        ->schema([
                            \Filament\Infolists\Components\TextEntry::make('caller_name')->label('Caller Name')->placeholder('Not provided'),
                            \Filament\Infolists\Components\TextEntry::make('caller_phone')->label('Caller Phone')->placeholder('Not provided'),
                            \Filament\Infolists\Components\TextEntry::make('sub_city')->label('Sub City'),
                            \Filament\Infolists\Components\TextEntry::make('woreda')
                                ->formatStateUsing(fn (?string $state): string => filled($state) ? 'Woreda ' . $state : '-'),
                            \Filament\Infolists\Components\TextEntry::make('createdBy.name')->label('Recorded By')->placeholder('Portal/Public'),
                            \Filament\Infolists\Components\TextEntry::make('created_at')->label('Created At')->dateTime(),
                        ]),
                ]),
            \Filament\Schemas\Components\Section::make('Location Details')
                ->schema([
                    \Filament\Infolists\Components\TextEntry::make('sub_city')->label('Sub City'),
                    \Filament\Infolists\Components\TextEntry::make('woreda')
                        ->formatStateUsing(fn (?string $state): string => filled($state) ? 'Woreda ' . $state : '-'),
                    \Filament\Infolists\Components\TextEntry::make('unique_place')->label('Unique Place (ልዩ መጠርያ)'),
                    \Filament\Infolists\Components\TextEntry::make('specific_address')->label('Specific Address'),
                ]),
            \Filament\Schemas\Components\Section::make('Workflow Notes')
                ->schema([
                    \Filament\Infolists\Components\TextEntry::make('supervisor_comment')->label('Supervisor Comment')->placeholder('No supervisor comment'),
                    \Filament\Infolists\Components\TextEntry::make('director_comment')->label('Director Comment')->placeholder('No director comment'),
                    \Filament\Infolists\Components\TextEntry::make('investigation_status')
                        ->label('Investigation Status')
                        ->placeholder('Not started')
                        ->formatStateUsing(fn (?string $state): string => filled($state) ? (Tip::getStatusLabels()[$state] ?? str($state)->replace('_', ' ')->title()->toString()) : 'Not started'),
                    \Filament\Infolists\Components\TextEntry::make('sub_city_notes')->label('Sub City Notes')->placeholder('No notes'),
                ])
                ->visible(fn (?Tip $record): bool => $record?->tip_source === Tip::SOURCE_CALL_CENTER),
            \Filament\Schemas\Components\Section::make('Investigation Responses')
                ->schema([
                    \Filament\Infolists\Components\TextEntry::make('investigation_responses')
                        ->label('Responses')
                        ->state(function (Tip $record): string {
                            $updates = $record->updates()
                                ->with('user')
                                ->where('update_type', 'investigation_note')
                                ->latest()
                                ->get();

                            if ($updates->isEmpty()) {
                                return 'No investigation responses yet.';
                            }

                            return $updates->map(function ($update): string {
                                $lines = [
                                    '**' . e($update->created_at?->format('M j, Y g:i A') ?? 'Unknown date') . '** by ' . e($update->user?->name ?? 'Unknown user'),
                                    e($update->message),
                                ];

                                $attachments = collect($update->attachments ?? []);

                                if ($attachments->isNotEmpty()) {
                                    $lines[] = $attachments
                                        ->map(fn (string $path): string => '- [Attachment](' . asset('storage/' . $path) . ')')
                                        ->implode("\n");
                                }

                                return implode("\n\n", $lines);
                            })->implode("\n\n---\n\n");
                        })
                        ->markdown()
                        ->columnSpanFull(),
                ])
                ->visible(fn (?Tip $record): bool => $record?->tip_source === Tip::SOURCE_CALL_CENTER),
            \Filament\Schemas\Components\Section::make('Evidence & Media')
                ->schema([
                    \Filament\Infolists\Components\TextEntry::make('evidence_description')
                        ->label('Evidence Description')
                        ->placeholder('No written evidence description')
                        ->columnSpanFull(),
                    \Filament\Infolists\Components\TextEntry::make('evidence_files_preview')
                        ->label('Attached Files')
                        ->state(fn (Tip $record): string => static::renderEvidenceHtml($record))
                        ->html()
                        ->columnSpanFull(),
                ])
                ->visible(fn (?Tip $record): bool => !empty($record?->evidence_files) || filled($record?->evidence_description) || (bool) $record?->has_evidence),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTips::route('/'),
            'create' => Pages\CreateTip::route('/create'),
            'view' => Pages\ViewTip::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['createdBy', 'assignedTo', 'assignedDepartment']);
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return $query;
        }

        if ($user->can('manage_call_tip_workflow') || $user->can('review_director_call_tips')) {
            return $query->where('tip_source', Tip::SOURCE_CALL_CENTER);
        }

        $subCityValues = \App\Helpers\JurisdictionHelper::getSubCityValues($user);
        $woredaValues = \App\Helpers\JurisdictionHelper::getWoredaValues($user);

        // Supervisor: sees call center tips in their jurisdiction (or needing supervisor review), public tips, and assigned tips
        if ($user->hasRole('supervisor')) {
            return $query->where(function (Builder $q) use ($user, $subCityValues, $woredaValues) {
                if (!empty($subCityValues)) {
                    $q->where(function ($subQ) use ($subCityValues, $woredaValues) {
                        $subQ->whereIn('sub_city', $subCityValues);
                        if (!empty($woredaValues)) {
                            $subQ->where(function ($wq) use ($woredaValues) {
                                $wq->whereIn('woreda', $woredaValues)
                                   ->orWhereNull('woreda');
                            });
                        }
                    });
                }
                if ($user->can('review_supervisor_call_tips')) {
                    $q->orWhere('status', Tip::STATUS_PENDING_SUPERVISOR_REVIEW);
                }
                $q->orWhere('assigned_to', $user->id)
                  ->orWhere('created_by', $user->id);
            });
        }

        // Woreda Coordinator: sees public tips and woreda-dispatched call tips in their jurisdiction
        if ($user->hasRole('woreda_coordinator') || $user->can('verify_tips')) {
            return $query->where(function (Builder $q) use ($user, $subCityValues, $woredaValues) {
                if (!empty($subCityValues) && !empty($woredaValues)) {
                    $q->where(function ($subQ) use ($subCityValues, $woredaValues) {
                        $subQ->whereIn('sub_city', $subCityValues)
                             ->whereIn('woreda', $woredaValues);
                    });
                }
                $q->orWhere('created_by', $user->id);
            });
        }

        // Field Officer & Enforcement Officer: sees tips assigned to them or active in their woreda
        if ($user->hasAnyRole(['field_officer', 'enforcement_officer'])) {
            return $query->where(function (Builder $q) use ($user, $subCityValues, $woredaValues) {
                $q->where('assigned_to', $user->id);
                if (!empty($subCityValues) && !empty($woredaValues)) {
                    $q->orWhere(function ($subQ) use ($subCityValues, $woredaValues) {
                        $subQ->whereIn('sub_city', $subCityValues)
                             ->whereIn('woreda', $woredaValues)
                             ->whereIn('status', [
                                 Tip::STATUS_DISPATCHED,
                                 Tip::STATUS_UNDER_INVESTIGATION,
                                 Tip::STATUS_INVESTIGATING,
                                 Tip::STATUS_VERIFIED,
                             ]);
                    });
                }
                $q->orWhere('created_by', $user->id);
            });
        }

        if ($user->can('manage_sub_city_call_tips') && !empty($subCityValues)) {
            return $query
                ->where('tip_source', Tip::SOURCE_CALL_CENTER)
                ->whereIn('sub_city', $subCityValues);
        }

        if ($user->can('manage_woreda_call_tips') && !empty($subCityValues) && !empty($woredaValues)) {
            return $query
                ->where('tip_source', Tip::SOURCE_CALL_CENTER)
                ->whereIn('sub_city', $subCityValues)
                ->whereIn('woreda', $woredaValues);
        }

        if ($user->can('create_call_tips') || $user->can('view_own_call_tips')) {
            return $query
                ->where('tip_source', Tip::SOURCE_CALL_CENTER)
                ->where('created_by', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole([
                'admin',
                'super_admin',
                'call_center_agent',
                'call_center_manager',
                'woreda_coordinator',
                'supervisor',
                'field_officer',
                'enforcement_officer',
            ]) ||
            $user->can('manage_call_tip_workflow') ||
            $user->can('review_supervisor_call_tips') ||
            $user->can('review_director_call_tips') ||
            $user->can('manage_sub_city_call_tips') ||
            $user->can('manage_woreda_call_tips') ||
            $user->can('create_call_tips') ||
            $user->can('view_own_call_tips') ||
            $user->can('verify_tips')
        );
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return (bool) $user
            && ! $user->hasRole('call_center_manager')
            && (
                $user->hasAnyRole(['admin', 'super_admin', 'call_center_agent'])
                || $user->can('create_call_tips')
            );
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getPendingNavigationCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getPendingNavigationCount() > 10 ? 'danger' : 'warning';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    private static function canRunSupervisorAction(Tip $record): bool
    {
        $user = auth()->user();

        return (bool) $user
            && $record->tip_source === Tip::SOURCE_CALL_CENTER
            && $record->status === Tip::STATUS_PENDING_SUPERVISOR_REVIEW
            && ($user->hasAnyRole(['admin', 'super_admin', 'supervisor']) || $user->can('review_supervisor_call_tips'));
    }

    private static function canRunDirectorAction(Tip $record): bool
    {
        $user = auth()->user();

        return (bool) $user
            && $record->tip_source === Tip::SOURCE_CALL_CENTER
            && in_array($record->status, static::directorQueueStatuses(), true)
            && ($user->hasAnyRole(['admin', 'super_admin', 'call_center_manager']) || $user->can('review_director_call_tips'));
    }

    private static function canRunInvestigationAction(Tip $record): bool
    {
        $user = auth()->user();

        if (! $user || $record->tip_source !== Tip::SOURCE_CALL_CENTER) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return in_array($record->status, [
                Tip::STATUS_DISPATCHED,
                Tip::STATUS_UNDER_INVESTIGATION,
                Tip::STATUS_ESCALATED_TO_SUB_CITY,
                Tip::STATUS_ESCALATED_TO_HEAD_OFFICE,
            ], true);
        }

        if ($user->can('review_director_call_tips') || $user->hasRole('call_center_manager')) {
            return ($record->status === Tip::STATUS_UNDER_INVESTIGATION && $record->dispatch_to === 'head_office')
                || $record->status === Tip::STATUS_ESCALATED_TO_HEAD_OFFICE;
        }

        $subCityMatch = \App\Helpers\JurisdictionHelper::matchesSubCity($user, $record->sub_city);
        $woredaMatch = \App\Helpers\JurisdictionHelper::matchesWoreda($user, $record->woreda);

        if (($user->can('manage_sub_city_call_tips') || $user->hasAnyRole(['admin', 'supervisor'])) && $subCityMatch) {
            return in_array($record->status, [
                Tip::STATUS_DISPATCHED,
                Tip::STATUS_UNDER_INVESTIGATION,
                Tip::STATUS_ESCALATED_TO_SUB_CITY,
            ], true);
        }

        if (($user->can('manage_woreda_call_tips') || $user->hasAnyRole(['woreda_coordinator', 'field_officer', 'enforcement_officer', 'supervisor'])) && $subCityMatch && $woredaMatch) {
            return in_array($record->status, [Tip::STATUS_DISPATCHED, Tip::STATUS_UNDER_INVESTIGATION], true);
        }

        return false;
    }

    private static function directorQueueStatuses(): array
    {
        return [
            Tip::STATUS_PENDING_DIRECTOR_REVIEW,
            Tip::STATUS_ESCALATED_TO_HEAD_OFFICE,
        ];
    }

    private static function getPendingNavigationCount(): int
    {
        $user = auth()->user();

        if (! $user) {
            return 0;
        }

        return (int) cache()->remember('tip_nav_pending_count_' . $user->id, 60, function () use ($user) {
            $query = Tip::query()->where('tip_source', Tip::SOURCE_CALL_CENTER);

            if ($user->hasRole('admin') || $user->can('manage_call_tip_workflow')) {
                return $query
                    ->whereIn('status', [
                        Tip::STATUS_PENDING_SUPERVISOR_REVIEW,
                        Tip::STATUS_PENDING_DIRECTOR_REVIEW,
                        Tip::STATUS_DISPATCHED,
                        Tip::STATUS_UNDER_INVESTIGATION,
                        Tip::STATUS_ESCALATED_TO_SUB_CITY,
                        Tip::STATUS_ESCALATED_TO_HEAD_OFFICE,
                    ])
                    ->count();
            }

            if ($user->can('review_supervisor_call_tips') || $user->hasRole('supervisor')) {
                return $query
                    ->where('status', Tip::STATUS_PENDING_SUPERVISOR_REVIEW)
                    ->count();
            }

            if ($user->can('review_director_call_tips') || $user->hasRole('call_center_manager')) {
                return $query
                    ->where(function (Builder $query): void {
                        $query
                            ->whereIn('status', static::directorQueueStatuses())
                            ->orWhere(function (Builder $query): void {
                                $query
                                    ->where('status', Tip::STATUS_UNDER_INVESTIGATION)
                                    ->where('dispatch_to', 'head_office');
                            });
                    })
                    ->count();
            }

            if ($user->can('manage_sub_city_call_tips') || $user->hasRole('supervisor')) {
                $subCities = \App\Helpers\JurisdictionHelper::getSubCityValues($user);
                if (!empty($subCities)) {
                    return $query
                        ->whereIn('sub_city', $subCities)
                        ->where(function (Builder $query): void {
                            $query
                                ->where('status', Tip::STATUS_ESCALATED_TO_SUB_CITY)
                                ->orWhere(function (Builder $query): void {
                                    $query
                                        ->whereIn('status', [Tip::STATUS_DISPATCHED, Tip::STATUS_UNDER_INVESTIGATION])
                                        ->where(function (Builder $query): void {
                                            $query
                                                ->whereNull('dispatch_to')
                                                ->orWhere('dispatch_to', 'sub_city');
                                        });
                                });
                        })
                        ->count();
                }
            }

            if ($user->can('manage_woreda_call_tips') || $user->hasAnyRole(['woreda_coordinator', 'field_officer', 'enforcement_officer'])) {
                $subCities = \App\Helpers\JurisdictionHelper::getSubCityValues($user);
                $woredas = \App\Helpers\JurisdictionHelper::getWoredaValues($user);
                if (!empty($subCities) && !empty($woredas)) {
                    return $query
                        ->whereIn('sub_city', $subCities)
                        ->whereIn('woreda', $woredas)
                        ->whereIn('status', [Tip::STATUS_DISPATCHED, Tip::STATUS_UNDER_INVESTIGATION])
                        ->count();
                }
            }

            if ($user->can('create_call_tips') || $user->can('view_own_call_tips')) {
                return $query
                    ->where('created_by', $user->id)
                    ->whereIn('status', [
                        Tip::STATUS_PENDING_SUPERVISOR_REVIEW,
                        Tip::STATUS_PENDING_DIRECTOR_REVIEW,
                        Tip::STATUS_DISPATCHED,
                        Tip::STATUS_UNDER_INVESTIGATION,
                        Tip::STATUS_ESCALATED_TO_SUB_CITY,
                        Tip::STATUS_ESCALATED_TO_HEAD_OFFICE,
                    ])
                    ->count();
            }

            return 0;
        });
    }

    public static function canRunAssignAction(Tip $record): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        $canAssign = $user->hasAnyRole(['admin', 'super_admin', 'supervisor']) || $user->can('assign_cases');
        if (! $canAssign) {
            return false;
        }

        if ($record->tip_source !== Tip::SOURCE_CALL_CENTER) {
            // Public tips: Can be assigned once verified by Woreda Coordinator, or if pending / already investigating (to reassign)
            return in_array($record->status, [
                Tip::STATUS_VERIFIED,
                Tip::STATUS_PENDING,
                Tip::STATUS_INVESTIGATING,
            ], true);
        }

        // Call center tips: Supervisor or admin can assign once dispatched or under investigation
        return in_array($record->status, [
            Tip::STATUS_DISPATCHED,
            Tip::STATUS_UNDER_INVESTIGATION,
        ], true);
    }

    public static function getInvestigationStatusOptions(Tip $record, ?User $user = null): array
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return [];
        }

        $isSuperAdminOrAdmin = $user->hasAnyRole(['admin', 'super_admin']);
        $isSupervisor = $user->hasRole('supervisor') || $user->can('assign_cases');
        $isWoredaCoordinator = $user->hasRole('woreda_coordinator') || $user->can('verify_tips');
        $isFieldOfficer = $user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer']);

        // 1. ANTI-CORRUPTION RULE (Four-Eyes Principle):
        // Field patrol officers on the ground CANNOT unilaterally close or escalate to Sub-City.
        // They submit field reports, evidence, and citations while keeping the case under investigation.
        if ($isFieldOfficer && ! $isSupervisor && ! $isWoredaCoordinator && ! $isSuperAdminOrAdmin) {
            return [
                Tip::STATUS_UNDER_INVESTIGATION => 'Update Investigation Notes / Evidence (Under Investigation)',
            ];
        }

        $options = [
            Tip::STATUS_UNDER_INVESTIGATION => 'Under Investigation',
            Tip::STATUS_CLOSED => 'Closed (Resolved)',
        ];

        // Whether the tip is currently at or above Sub-City level:
        $isAtSubCityOrHeadOffice = in_array($record->status, [
            Tip::STATUS_ESCALATED_TO_SUB_CITY,
            Tip::STATUS_ESCALATED_TO_HEAD_OFFICE,
        ], true) || $record->dispatch_to === 'sub_city' || $record->dispatch_to === 'head_office';

        // 2. WOREDA LEVEL (Woreda Coordinator / Woreda Supervisor):
        // Can escalate to Sub-City ONLY if the tip is currently at Woreda level.
        // It CANNOT escalate to Sub-City if it is ALREADY at Sub-City or Head Office!
        if (($isWoredaCoordinator || $isSupervisor || $isSuperAdminOrAdmin) && ! $isAtSubCityOrHeadOffice) {
            $options[Tip::STATUS_ESCALATED_TO_SUB_CITY] = 'Escalate to Sub-City';
        }

        // 3. SUB-CITY & ADMIN LEVEL:
        // When a case is at Sub-City:
        // - It CANNOT escalate to Sub-City (cannot send to itself).
        // - It CAN dispatch down to the local Woreda office.
        // - It CAN escalate to Head Office (City Task Force) if beyond sub-city capability.
        $canManageSubCity = $user->can('manage_sub_city_call_tips') || $user->hasRole('supervisor') || $isSuperAdminOrAdmin;
        if ($canManageSubCity && ($isAtSubCityOrHeadOffice || $isSuperAdminOrAdmin)) {
            if (filled($record->woreda)) {
                $options[Tip::STATUS_DISPATCHED] = 'Dispatch down to Woreda ' . $record->woreda;
            }
            if ($record->status !== Tip::STATUS_ESCALATED_TO_HEAD_OFFICE && $record->dispatch_to !== 'head_office') {
                $options[Tip::STATUS_ESCALATED_TO_HEAD_OFFICE] = 'Escalate to Head Office (City Task Force)';
            }
        }

        return $options;
    }

    public static function getAssignableOfficers(?Tip $record = null): array
    {
        $user = auth()->user();
        $query = User::whereHas('roles', fn ($q) => $q->whereIn('name', [
            'field_officer',
            'enforcement_officer',
            'officer',
            'supervisor',
        ]));

        if ($user && $user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            if ($subCityId) {
                $query->where(function ($q) use ($subCityId) {
                    $q->where('sub_city_id', $subCityId)
                      ->orWhereNull('sub_city_id');
                });
            }
        } elseif ($record && $record->sub_city) {
            $allowedSubCities = [$record->sub_city];
            $query->where(function ($q) use ($allowedSubCities) {
                $q->whereIn('sub_city', $allowedSubCities)
                  ->orWhereNull('sub_city_id');
            });
        }

        return $query->with('roles')->get()->mapWithKeys(function (User $officer) {
            $roleNames = $officer->roles->pluck('name')->map(fn ($r) => ucwords(str_replace('_', ' ', $r)))->implode(', ');
            $location = filled($officer->woreda) ? " ({$officer->woreda})" : '';
            return [$officer->id => "{$officer->name} [{$roleNames}]{$location}"];
        })->toArray();
    }

    public static function renderEvidenceHtml(Tip $record): string
    {
        $files = $record->evidence_files ?? [];
        if (empty($files) || !is_array($files)) {
            return '<div class="text-sm text-gray-500 italic p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">No evidence files attached.</div>';
        }

        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];
        $videoExts = ['mp4', 'mov', 'webm', 'ogg'];
        $audioExts = ['mp3', 'wav', 'ogg', 'm4a'];

        $html = '<div class="space-y-4">';

        $images = [];
        $videos = [];
        $audios = [];
        $documents = [];

        foreach ($files as $filePath) {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if (in_array($ext, $imageExts, true)) {
                $images[] = $filePath;
            } elseif (in_array($ext, $videoExts, true)) {
                $videos[] = $filePath;
            } elseif (in_array($ext, $audioExts, true)) {
                $audios[] = $filePath;
            } else {
                $documents[] = $filePath;
            }
        }

        // 1. Photos Gallery
        if (!empty($images)) {
            $html .= '<div>';
            $html .= '<h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2 flex items-center gap-1.5">';
            $html .= '<svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>';
            $html .= 'Photo Evidence (' . count($images) . ')</h4>';
            $html .= '<div class="grid grid-cols-2 md:grid-cols-3 gap-3">';
            foreach ($images as $imgPath) {
                $url = asset('storage/' . $imgPath);
                $html .= '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer" class="group relative block overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition">';
                $html .= '<img src="' . e($url) . '" class="w-full h-44 object-cover group-hover:scale-105 transition duration-300" loading="lazy" alt="Evidence photo" />';
                $html .= '<div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white text-xs font-semibold transition">Click to enlarge ↗</div>';
                $html .= '</a>';
            }
            $html .= '</div></div>';
        }

        // 2. Videos
        if (!empty($videos)) {
            $html .= '<div>';
            $html .= '<h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2 flex items-center gap-1.5">';
            $html .= '<svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>';
            $html .= 'Video Evidence (' . count($videos) . ')</h4>';
            $html .= '<div class="grid grid-cols-1 md:grid-cols-2 gap-3">';
            foreach ($videos as $vidPath) {
                $url = asset('storage/' . $vidPath);
                $html .= '<div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-black">';
                $html .= '<video controls preload="metadata" class="w-full max-h-64"><source src="' . e($url) . '">Your browser does not support HTML video.</video>';
                $html .= '<div class="p-2 bg-gray-50 dark:bg-gray-800 text-xs flex justify-between items-center">';
                $html .= '<span class="truncate max-w-[200px] text-gray-500">' . e(basename($vidPath)) . '</span>';
                $html .= '<a href="' . e($url) . '" download class="text-primary-600 hover:underline">Download</a>';
                $html .= '</div></div>';
            }
            $html .= '</div></div>';
        }

        // 3. Audio
        if (!empty($audios)) {
            $html .= '<div>';
            $html .= '<h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Audio Evidence (' . count($audios) . ')</h4>';
            $html .= '<div class="space-y-2">';
            foreach ($audios as $audPath) {
                $url = asset('storage/' . $audPath);
                $html .= '<div class="p-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">';
                $html .= '<audio controls class="w-full"><source src="' . e($url) . '"></audio>';
                $html .= '</div>';
            }
            $html .= '</div></div>';
        }

        // 4. Documents & other files
        if (!empty($documents)) {
            $html .= '<div>';
            $html .= '<h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Document Attachments (' . count($documents) . ')</h4>';
            $html .= '<div class="flex flex-wrap gap-2">';
            foreach ($documents as $docPath) {
                $url = asset('storage/' . $docPath);
                $html .= '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium text-primary-600 hover:bg-gray-100 transition">';
                $html .= '<svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>';
                $html .= e(basename($docPath)) . ' ↗</a>';
            }
            $html .= '</div></div>';
        }

        $html .= '</div>';

        return $html;
    }

    private static function isAdmin(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['admin', 'super_admin']);
    }
}
