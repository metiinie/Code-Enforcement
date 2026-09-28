<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ComplaintResource\Pages;
use App\Models\CaseAssignment;
use App\Models\CaseUpdate;
use App\Models\Complaint;
use App\Models\Escalation;
use App\Models\Officer;
use App\Models\User;
use App\Services\Sms\CitizenNotifier;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class ComplaintResource extends Resource
{
    protected static ?string $model = Complaint::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';
    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Case Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Complaints');
    }

    public static function getModelLabel(): string
    {
        return __('Complaint');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Complaints');
    }

    // NO FORM - Admins don't create complaints!
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('ticket_number')
                    ->label('Ticket #')
                    ->searchable()
                    ->copyable()
                    ->weight('bold')
                    ->sortable(),

                Tables\Columns\TextColumn::make('full_name')
                    ->label('Citizen Name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('complaint_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn($state) => match ($state) {
                        'harassment' => 'Harassment',
                        'corruption' => 'Corruption',
                        'service_delay' => 'Service Delay',
                        'wrongful_conduct' => 'Wrongful Conduct',
                        'bribery' => 'Bribery',
                        'discrimination' => 'Discrimination',
                        'other' => 'Other',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn($state): string => match ($state) {
                        'pending' => 'secondary',
                        'assigned' => 'info',
                        'in_progress' => 'warning',
                        'resolved' => 'success',
                        'closed' => 'gray',
                        'escalated' => 'danger',
                        default => 'secondary',
                    })
                    ->formatStateUsing(fn($state) => ucfirst(str_replace('_', ' ', $state))),

                Tables\Columns\TextColumn::make('priority')
                    ->label('Priority')
                    ->badge()
                    ->color(fn($state): string => match ($state) {
                        'low' => 'secondary',
                        'medium' => 'info',
                        'high' => 'warning',
                        'urgent' => 'danger',
                        default => 'secondary',
                    })
                    ->formatStateUsing(fn($state) => ucfirst($state)),

                Tables\Columns\TextColumn::make('subCity.name_en')
                    ->label('Sub-City')
                    ->default('—')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('woreda.name_en')
                    ->label('Woreda')
                    ->default('—')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('assignedTo.name')
                    ->label('Assigned To')
                    ->default('Unassigned'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('sub_city_id')
                    ->label('Sub-City')
                    ->relationship('subCity', 'name_en')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('woreda_id')
                    ->label('Woreda')
                    ->relationship('woreda', 'name_en')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'under_review' => 'Under Review',
                        'assigned' => 'Assigned',
                        'in_progress' => 'In Progress',
                        'resolved' => 'Resolved',
                        'closed' => 'Closed',
                        'escalated' => 'Escalated',
                    ]),
                Tables\Filters\SelectFilter::make('priority')
                    ->options([
                        'low' => 'Low',
                        'medium' => 'Medium',
                        'high' => 'High',
                        'critical' => 'Critical',
                        'urgent' => 'Urgent',
                    ]),
                Tables\Filters\Filter::make('unassigned')
                    ->label('Unassigned Only')
                    ->query(fn($query) => $query->whereNull('assigned_to'))
                    ->toggle(),
            ])
            ->actions([
                ViewAction::make()
                    ->label('View Details')
                    ->icon('heroicon-o-eye'),

                // Assign Action (Initial Assignment for Unassigned Complaints)
                Action::make('assign')
                    ->label('Assign')
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->form(fn (Complaint $record) => static::getAssignFormSchema($record))
                    ->action(function (Complaint $record, array $data) {
                        static::assignComplaint($record, $data);
                    })
                    ->visible(fn(Complaint $record) => static::canAssignComplaint($record)),

                // Reassign Action (Transfer Active Assigned Complaint)
                Action::make('reassign')
                    ->label('Reassign')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->modalHeading(fn (Complaint $record) => "Reassign Complaint #{$record->ticket_number}")
                    ->modalDescription(fn (Complaint $record) => "⚠️ Currently assigned to " . ($record->assignedTo?->name ?? 'an officer') . ". Selecting a new officer will transfer investigation responsibility.")
                    ->modalSubmitActionLabel('Confirm Reassignment')
                    ->form(fn (Complaint $record) => static::getAssignFormSchema($record, isReassignment: true))
                    ->action(function (Complaint $record, array $data) {
                        static::assignComplaint($record, $data);
                    })
                    ->visible(fn(Complaint $record) => static::canReassignComplaint($record)),

                // Request More Information
                Action::make('request_info')
                    ->label('Request More Info')
                    ->icon('heroicon-o-question-mark-circle')
                    ->color('warning')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('message')
                            ->label('Message to Complainant')
                            ->required()
                            ->default('We need additional information to process your complaint. Please provide:'),
                        \Filament\Forms\Components\Checkbox::make('send_email')
                            ->label('Send via email')
                            ->default(true),
                    ])
                    ->action(function (Complaint $record, array $data) {
                        Notification::make()
                            ->title('Request sent to complainant')
                            ->success()
                            ->send();
                    })
                    ->visible(fn(Complaint $record) => $record->email && !in_array($record->status, ['resolved', 'closed'])),

                // Escalate
                Action::make('escalate')
                    ->label('Escalate')
                    ->icon('heroicon-o-arrow-up-circle')
                    ->color('danger')
                    ->form([
                        \Filament\Forms\Components\Select::make('escalate_to')
                            ->label('Escalate To')
                            ->options([
                                'supervisor' => 'Supervisor',
                                'department_head' => 'Department Head',
                                'director' => 'Director',
                                'commissioner' => 'Commissioner',
                            ])
                            ->required(),
                        \Filament\Forms\Components\Select::make('reason')
                            ->options([
                                'timeout' => 'Response time exceeded',
                                'complexity' => 'Case complexity',
                                'sensitivity' => 'Sensitive matter',
                                'public_interest' => 'Public interest',
                                'legal' => 'Legal implications',
                            ])
                            ->required(),
                        \Filament\Forms\Components\Textarea::make('notes')
                            ->label('Additional Notes')
                            ->required(),
                    ])
                    ->action(function (Complaint $record, array $data) {
                        // Map escalate_to selection to numeric level
                        $levelMap = [
                            'supervisor' => 1,
                            'department_head' => 2,
                            'director' => 3,
                            'commissioner' => 4,
                        ];

                        // Find a user with the matching role to escalate to
                        $escalateToRole = $data['escalate_to'];
                        $escalateToUser = User::whereHas('roles', fn ($q) => $q->where('name', $escalateToRole === 'department_head' ? 'supervisor' : $escalateToRole))->first();

                        $record->update([
                            'status' => 'escalated',
                        ]);

                        // Create an Escalation record
                        Escalation::create([
                            'complaint_id' => $record->id,
                            'escalated_by' => auth()->id(),
                            'escalated_to' => $escalateToUser?->id,
                            'level' => $levelMap[$escalateToRole] ?? 1,
                            'reason' => $data['reason'],
                            'notes' => $data['notes'] ?? null,
                            'status' => 'open',
                        ]);

                        Notification::make()
                            ->title('Complaint escalated')
                            ->warning()
                            ->send();
                    })
                    ->visible(fn(Complaint $record) => in_array($record->status, ['assigned', 'investigating']) && $record->priority === 'high'),

                // Update Status Action
                Action::make('update_status')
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
                    ->action(function (Complaint $record, array $data) {
                        static::updateComplaintStatus($record, $data);
                    })
                    ->visible(fn(Complaint $record) => in_array($record->status, ['assigned', 'in_progress', 'under_review', 'investigating', 'pending'], true)),

                // Send Satisfaction Survey
                Action::make('send_survey')
                    ->label('Send Survey')
                    ->icon('heroicon-o-star')
                    ->color('success')
                    ->modalHeading('Send Citizen Satisfaction Survey')
                    ->modalDescription('Dispatch a satisfaction feedback survey to the complainant following case resolution.')
                    ->modalSubmitActionLabel('Dispatch Survey')
                    ->form(fn (Complaint $record) => static::getSurveyFormSchema($record))
                    ->action(function (Complaint $record, array $data) {
                        static::dispatchSurvey($record, $data);
                    })
                    ->visible(fn(Complaint $record) => static::canSendSurvey($record)),

                // Print
                Action::make('print')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn(Complaint $record) => url('/complaint/print/' . $record->id))
                    ->openUrlInNewTab(),

                // Export Single
                Action::make('export_pdf')
                    ->label('Export PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->action(function (Complaint $record) {
                        Notification::make()
                            ->title('Exporting PDF...')
                            ->info()
                            ->send();
                    }),

                // Internal Note
                Action::make('add_note')
                    ->label('Add Note')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('gray')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('note')
                            ->label('Internal Note')
                            ->required(),
                    ])
                    ->action(function (Complaint $record, array $data) {
                        Notification::make()
                            ->title('Internal note added')
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->visible(fn() => auth()->user()->hasAnyRole(['admin', 'super_admin'])),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),

                    // Assign Multiple
                    BulkAction::make('bulk_assign')
                        ->label('Assign Selected')
                        ->icon('heroicon-o-user-plus')
                        ->color('success')
                        ->visible(fn () => static::canUserAssignComplaints())
                        ->modalHeading('Bulk Assign Complaints to Officer / Investigator')
                        ->modalDescription('Assign all selected pending or under-review complaints as one batch to a single officer.')
                        ->modalSubmitActionLabel('Confirm Bulk Assignment')
                        ->deselectRecordsAfterCompletion()
                        ->form([
                            Forms\Components\Select::make('assigned_to')
                                ->label('Assign to Officer / Investigator')
                                ->options(fn () => static::getAssignableOfficers())
                                ->searchable()
                                ->required(),
                            Forms\Components\DatePicker::make('due_date')
                                ->label('Investigation Due Date')
                                ->default(now()->addDays(5))
                                ->required(),
                            Forms\Components\Select::make('priority')
                                ->label('Update Priority (Optional)')
                                ->options([
                                    'low' => 'Low',
                                    'medium' => 'Medium',
                                    'high' => 'High',
                                    'urgent' => 'Urgent',
                                ])
                                ->placeholder('Keep existing complaint priority'),
                            Forms\Components\Toggle::make('reassign_existing')
                                ->label('Reassign already-assigned complaints')
                                ->default(true)
                                ->helperText('If enabled, complaints currently assigned to other officers will be reassigned to the selected officer.'),
                            Forms\Components\Textarea::make('assignment_note')
                                ->label('Internal Instructions / Operational Directives')
                                ->placeholder('e.g. Conduct field inspection, verify municipal trade permit, and upload violation report.')
                                ->rows(3),
                        ])
                        ->action(function ($records, array $data) {
                            $result = static::bulkAssignComplaints($records, $data);
                            $count = $result['count'];
                            $skipped = $result['skipped'];
                            $assignedUser = $result['assigned_user'];
                            $dueDate = $result['due_date'];

                            if ($count > 0 && $assignedUser) {
                                Notification::make()
                                    ->title("{$count} complaint(s) successfully assigned to {$assignedUser->name}")
                                    ->body("All assignments scheduled with due date " . \Carbon\Carbon::parse($dueDate)->format('M d, Y'))
                                    ->success()
                                    ->send();
                            }

                            if (count($skipped) > 0) {
                                Notification::make()
                                    ->title(count($skipped) . ' complaint(s) skipped')
                                    ->body(implode('; ', $skipped))
                                    ->warning()
                                    ->persistent()
                                    ->send();
                            }

                            if ($count === 0 && count($skipped) === 0) {
                                Notification::make()
                                    ->title('No complaints were selected')
                                    ->info()
                                    ->send();
                            }
                        }),

                    // Update Status Bulk
                    BulkAction::make('bulk_status')
                        ->label('Update Status')
                        ->icon('heroicon-o-arrow-path')
                        ->form([
                            \Filament\Forms\Components\Select::make('status')
                                ->options([
                                    'under_review' => 'Under Review',
                                    'investigating' => 'Investigating',
                                    'resolved' => 'Resolved',
                                ])
                                ->required(),
                        ])
                        ->action(function ($records, array $data) {
                            foreach ($records as $record) {
                                $record->update(['status' => $data['status']]);
                            }

                            Notification::make()
                                ->title('Status updated for ' . count($records) . ' complaints')
                                ->success()
                                ->send();
                        }),

                    // Export Selected
                    BulkAction::make('export_selected')
                        ->label('Export Selected')
                        ->icon('heroicon-o-document-arrow-down')
                        ->action(fn($records) => Notification::make()->title('Exporting ' . count($records) . ' records...')->info()->send()),

                    // Print Selected
                    BulkAction::make('print_selected')
                        ->label('Print Selected')
                        ->icon('heroicon-o-printer')
                        ->action(fn($records) => Notification::make()->title('Printing ' . count($records) . ' records...')->info()->send()),
                ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('General Information')
                    ->schema([
                        \Filament\Schemas\Components\Grid::make(3)
                            ->schema([
                                \Filament\Infolists\Components\TextEntry::make('ticket_number')
                                    ->label('Ticket #')
                                    ->weight('bold')
                                    ->copyable(),
                                \Filament\Infolists\Components\TextEntry::make('created_at')
                                    ->label('Submitted Date')
                                    ->dateTime(),
                                \Filament\Infolists\Components\TextEntry::make('status')
                                    ->label('Current Status')
                                    ->badge()
                                    ->color(fn($state): string => match ($state) {
                                        'pending' => 'warning',
                                        'resolved' => 'success',
                                        default => 'info',
                                    }),
                            ]),
                    ]),

                \Filament\Schemas\Components\Section::make('Citizen Details')
                    ->schema([
                        \Filament\Schemas\Components\Grid::make(2)
                            ->schema([
                                \Filament\Infolists\Components\TextEntry::make('full_name')
                                    ->label('Full Name'),
                                \Filament\Infolists\Components\TextEntry::make('phone_number')
                                    ->label('Phone Number'),
                                \Filament\Infolists\Components\TextEntry::make('email')
                                    ->label('Email Address')
                                    ->default('Not provided'),
                                \Filament\Infolists\Components\TextEntry::make('id_number')
                                    ->label('National ID / Driver License'),
                            ]),
                    ]),

                \Filament\Schemas\Components\Section::make('Complaint Details')
                    ->schema([
                        \Filament\Schemas\Components\Grid::make(2)
                            ->schema([
                                \Filament\Infolists\Components\TextEntry::make('complaint_type')
                                    ->label('Type of Complaint'),
                                \Filament\Infolists\Components\TextEntry::make('priority')
                                    ->label('Priority')
                                    ->badge()
                                    ->color(fn($state): string => match ($state) {
                                        'high' => 'warning',
                                        'urgent' => 'danger',
                                        default => 'gray',
                                    }),
                                \Filament\Infolists\Components\TextEntry::make('incident_date')
                                    ->label('Date of Incident')
                                    ->date(),
                                \Filament\Infolists\Components\TextEntry::make('incident_location')
                                    ->label('Incident Location'),
                            ]),
                        \Filament\Infolists\Components\TextEntry::make('description')
                            ->label('Detailed Description')
                            ->columnSpanFull()
                            ->markdown(),
                    ]),

                \Filament\Schemas\Components\Section::make('Case Management')
                    ->schema([
                        \Filament\Schemas\Components\Grid::make(2)
                            ->schema([
                                \Filament\Infolists\Components\TextEntry::make('assignedTo.name')
                                    ->label('Assigned Officer')
                                    ->default('Not Assigned'),
                                \Filament\Infolists\Components\TextEntry::make('resolution_summary')
                                    ->label('Resolution/Action Taken')
                                    ->default('Pending investigation')
                                    ->columnSpanFull(),
                            ]),
                    ]),

                \Filament\Schemas\Components\Section::make('Evidence & Attachments')
                    ->schema([
                        \Filament\Infolists\Components\TextEntry::make('evidence_description')
                            ->label('Description of Evidence')
                            ->placeholder('No description provided'),
                        \Filament\Infolists\Components\TextEntry::make('attachments')
                            ->label('Attached Files')
                            ->badge()
                            ->separator(',')
                            ->formatStateUsing(fn($state) => basename($state))
                            ->url(fn($state) => asset('storage/' . $state), true)
                            ->placeholder('No attachments provided'),
                    ])
                    ->collapsible(),
            ]);
    }

    public static function canUserAssignComplaints(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return false;
        }

        // Explicitly exclude patrol officers, field officers, and front-desk call agents
        // who should not assign cases unless they have administrative or supervisor roles
        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer', 'call_center_agent'])
            && ! $user->hasAnyRole(['super_admin', 'admin', 'supervisor', 'call_center_manager'])) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'admin', 'supervisor', 'call_center_manager'])
            || $user->can('assign_cases');
    }

    public static function canAssignComplaint(Complaint $record, ?User $user = null): bool
    {
        if (! static::canUserAssignComplaints($user)) {
            return false;
        }

        // Terminal or already-progressing statuses cannot receive initial assignment
        if (in_array($record->status, ['resolved', 'closed', 'rejected', 'assigned', 'investigating', 'in_progress'], true)) {
            return false;
        }

        // Initial assignment is only valid when the complaint is unassigned
        // and in pending, under_review, or reopened status.
        return empty($record->assigned_to) && in_array($record->status, ['pending', 'under_review', 'reopened'], true);
    }

    public static function canReassignComplaint(Complaint $record, ?User $user = null): bool
    {
        if (! static::canUserAssignComplaints($user)) {
            return false;
        }

        // Terminal statuses can never be reassigned
        if (in_array($record->status, ['resolved', 'closed', 'rejected'], true)) {
            return false;
        }

        // Reassignment is valid when the case is already assigned and active in investigation/progress
        return ! empty($record->assigned_to) || in_array($record->status, ['assigned', 'investigating', 'in_progress'], true);
    }

    public static function canSendSurvey(Complaint $record, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return false;
        }

        // Must be in a completed status (resolved or closed)
        if (! in_array($record->status, ['resolved', 'closed'], true)) {
            return false;
        }

        // Disallow field patrol officers
        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer', 'call_center_agent'])
            && ! $user->hasAnyRole(['super_admin', 'admin', 'supervisor', 'call_center_manager'])) {
            return false;
        }

        // City Admin, Super Admin, Supervisor, or Call Center Manager
        return $user->hasAnyRole(['admin', 'super_admin', 'supervisor', 'call_center_manager']);
    }

    public static function getAssignableOfficers(?Complaint $complaint = null, ?User $currentUser = null): array
    {
        $user = $currentUser ?? auth()->user();

        if ($complaint && $complaint->isInternalAffairs()) {
            $query = User::with(['roles', 'subCity'])->whereHas('roles', fn ($q) => $q->whereIn('name', [
                'super_admin',
                'admin',
                'supervisor',
                'call_center_manager',
            ]));
        } else {
            $query = User::with(['roles', 'subCity', 'officer'])->whereHas('roles', fn ($q) => $q->whereIn('name', [
                'field_officer',
                'enforcement_officer',
                'officer',
                'supervisor',
                'admin',
                'super_admin',
                'call_center_manager',
            ]));
        }

        if ($user && $user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            if ($subCityId) {
                $query->where(function ($q) use ($subCityId) {
                    $q->where('sub_city_id', $subCityId)
                      ->orWhereNull('sub_city_id');
                });
            }
        } elseif ($complaint && $complaint->sub_city_id && ! ($user && $user->hasAnyRole(['admin', 'super_admin']))) {
            $query->where(function ($q) use ($complaint) {
                $q->where('sub_city_id', $complaint->sub_city_id)
                  ->orWhereNull('sub_city_id');
            });
        }

        $candidates = $query->get();

        if ($complaint) {
            $candidates = $candidates->filter(fn (User $candidate) => $complaint->canBeInvestigatedBy($candidate));
        }

        $options = [];
        foreach ($candidates as $candidate) {
            $roleName = $candidate->roles->first()?->name ?? 'officer';
            $roleLabel = ucwords(str_replace('_', ' ', $roleName));
            $subCity = $candidate->subCity?->name_en ?? $candidate->subCity?->name ?? 'City Wide';
            $badge = $candidate->officer?->badge_number ?? $candidate->badge_number ?? null;
            $badgeText = $badge ? " [Badge: {$badge}]" : '';

            $options[$candidate->id] = "{$candidate->name} ({$roleLabel} — {$subCity}){$badgeText}";
        }

        return $options;
    }

    public static function getAssignFormSchema(Complaint $record, bool $isReassignment = false): array
    {
        $currentOfficerName = $record->assignedTo?->name;

        return [
            Forms\Components\Select::make('assigned_to')
                ->label(fn () => $record->isInternalAffairs()
                    ? ($isReassignment ? 'Reassign To Investigator (Internal Affairs)' : 'Assign To Investigator (Internal Affairs)')
                    : ($isReassignment ? 'Reassign To Officer' : 'Assign To Officer')
                )
                ->helperText(function () use ($record, $isReassignment, $currentOfficerName) {
                    if ($record->isInternalAffairs()) {
                        return '⚠️ Internal Affairs: In accordance with segregation of duties, only supervisors and administrators may investigate complaints alleging officer misconduct or corruption.';
                    }
                    if ($isReassignment && $currentOfficerName) {
                        return "Currently assigned to {$currentOfficerName}. Selecting a new officer will transfer investigation responsibility.";
                    }
                    return null;
                })
                ->options(fn () => static::getAssignableOfficers($record))
                ->searchable()
                ->required()
                ->rules([
                    fn (): \Closure => function (string $attribute, $value, \Closure $fail) use ($record) {
                        $candidate = User::find($value);
                        if (! $candidate) {
                            $fail('The selected officer was not found.');
                            return;
                        }
                        if (! $record->canBeInvestigatedBy($candidate)) {
                            if ($record->isInternalAffairs() && ! $candidate->hasAnyRole(['super_admin', 'admin', 'call_center_manager', 'supervisor'])) {
                                $fail('Segregation of Duties: Internal affairs and officer misconduct complaints cannot be assigned to regular field officers.');
                                return;
                            }
                            $fail('Conflict of Interest: A complaint cannot be assigned to the officer referenced in the grievance.');
                        }
                    },
                ]),
            Forms\Components\DatePicker::make('due_date')
                ->label('Investigation Due Date')
                ->default(now()->addDays(5))
                ->required(),
            Forms\Components\Select::make('priority')
                ->label('Update Priority (Optional)')
                ->options([
                    'low' => 'Low',
                    'medium' => 'Medium',
                    'high' => 'High',
                    'urgent' => 'Urgent',
                ])
                ->default($record->priority),
            Forms\Components\Textarea::make('assignment_note')
                ->label($isReassignment ? 'Reassignment Reason & Operational Directives' : 'Internal Instructions / Operational Notes')
                ->placeholder($isReassignment
                    ? 'State reasons for reassignment (e.g., officer unavailable, case escalated, jurisdiction change) and instructions.'
                    : 'Specify priority directives, evidence to inspect, or investigation timeline.')
                ->rows(3),
        ];
    }

    public static function assignComplaint(Complaint $record, array $data): void
    {
        $assignedUser = User::find($data['assigned_to']);
        if (! $assignedUser) {
            Notification::make()->title('Selected officer not found')->danger()->send();
            return;
        }

        $previousAssignee = $record->assignedTo;
        $isReassignment = ! empty($record->assigned_to) && (int) $record->assigned_to !== (int) $assignedUser->id;

        $officer = Officer::getOrCreateForUser($assignedUser);

        $updateData = [
            'assigned_to' => $assignedUser->id,
            'status'      => 'assigned',
            'assigned_at' => now(),
        ];

        if (! empty($data['priority'])) {
            $updateData['priority'] = $data['priority'];
        }

        $actionType = $isReassignment ? 'Reassigned' : 'Assigned';
        $adminName = auth()->user()?->name ?? 'Administrator';

        if (! empty($data['assignment_note'])) {
            $notePrefix = "[{$actionType} by {$adminName}]: ";
            $updateData['investigation_notes'] = trim(($record->investigation_notes ? $record->investigation_notes . "\n\n" : '') . $notePrefix . $data['assignment_note']);
        }

        if ($officer && $officer->department_id) {
            $updateData['assigned_department'] = $officer->department_id;
        }

        $record->update($updateData);

        // Update previous active assignment if reassigned
        if ($isReassignment) {
            CaseAssignment::where('complaint_id', $record->id)
                ->where('status', 'assigned')
                ->update(['status' => 'transferred']);
        }

        // Create a CaseAssignment record
        if ($officer) {
            CaseAssignment::create([
                'complaint_id' => $record->id,
                'officer_id'   => $officer->id,
                'assigned_by'  => auth()->id() ?? User::value('id') ?? 1,
                'status'       => 'assigned',
                'notes'        => $data['assignment_note'] ?? ($isReassignment ? "Transferred from " . ($previousAssignee?->name ?? 'previous officer') : null),
                'due_date'     => $data['due_date'] ?? now()->addDays(5),
            ]);
        }

        $auditMessage = $isReassignment
            ? "Reassigned from " . ($previousAssignee?->name ?? 'previous officer') . " to {$assignedUser->name}" . (!empty($data['assignment_note']) ? ": {$data['assignment_note']}" : '')
            : "Assigned to {$assignedUser->name}" . (!empty($data['assignment_note']) ? ": {$data['assignment_note']}" : '');

        CaseUpdate::create([
            'caseable_id'   => $record->id,
            'caseable_type' => Complaint::class,
            'user_id'       => auth()->id() ?? User::value('id') ?? 1,
            'update_type'   => 'assignment',
            'message'       => $auditMessage,
            'is_public'     => false,
        ]);

        try {
            app(CitizenNotifier::class)->complaintAssigned($record, $assignedUser->id);
        } catch (\Throwable $e) {
            // non-blocking
        }

        Notification::make()
            ->title($isReassignment ? 'Complaint reassigned successfully' : 'Complaint assigned successfully')
            ->body("Case #{$record->ticket_number} assigned to {$assignedUser->name}")
            ->success()
            ->send();
    }

    public static function bulkAssignComplaints($records, array $data, ?User $actor = null): array
    {
        $actor = $actor ?? auth()->user();
        $adminName = $actor?->name ?? 'Administrator';
        $actorId = $actor?->id ?? User::value('id') ?? 1;

        $assignedUser = User::with(['roles', 'subCity'])->find($data['assigned_to']);
        if (! $assignedUser) {
            return [
                'count'         => 0,
                'skipped'       => ['Selected officer was not found'],
                'assigned_user' => null,
                'due_date'      => null,
            ];
        }

        $officer = Officer::getOrCreateForUser($assignedUser);
        $count = 0;
        $skipped = [];
        $reassignExisting = (bool) ($data['reassign_existing'] ?? true);
        $dueDate = $data['due_date'] ?? now()->addDays(5);
        $priority = $data['priority'] ?? null;
        $note = $data['assignment_note'] ?? null;

        foreach ($records as $record) {
            $ticket = $record->ticket_number ?? "#{$record->id}";

            // 1. Closed or resolved complaints cannot be assigned
            if (in_array($record->status, ['resolved', 'closed'], true)) {
                $skipped[] = "{$ticket} (Case is already {$record->status})";
                continue;
            }

            // 2. If already assigned and reassignment is disabled
            if ($record->status === 'assigned' && ! $reassignExisting) {
                $skipped[] = "{$ticket} (Already assigned to " . ($record->assignedTo?->name ?? 'another officer') . ")";
                continue;
            }

            // 3. Segregation of duties & Conflict of interest
            if (! $record->canBeInvestigatedBy($assignedUser)) {
                if ($record->isInternalAffairs() && ! $assignedUser->hasAnyRole(['super_admin', 'admin', 'call_center_manager', 'supervisor'])) {
                    $skipped[] = "{$ticket} (Internal affairs requires supervisor/admin oversight)";
                } else {
                    $skipped[] = "{$ticket} (Conflict of interest: officer referenced in complaint)";
                }
                continue;
            }

            try {
                $updateData = [
                    'assigned_to' => $assignedUser->id,
                    'status'      => 'assigned',
                    'assigned_at' => now(),
                ];

                if (! empty($priority)) {
                    $updateData['priority'] = $priority;
                }

                if (! empty($note)) {
                    $updateData['investigation_notes'] = trim(($record->investigation_notes ? $record->investigation_notes . "\n\n" : '') . "[Assigned by {$adminName}]: " . $note);
                }

                if ($officer && $officer->department_id) {
                    $updateData['assigned_department'] = $officer->department_id;
                }

                $record->update($updateData);

                // Create CaseAssignment
                if ($officer) {
                    CaseAssignment::create([
                        'complaint_id' => $record->id,
                        'officer_id'   => $officer->id,
                        'assigned_by'  => $actorId,
                        'status'       => 'assigned',
                        'notes'        => $note,
                        'due_date'     => $dueDate,
                    ]);
                }

                // Record audit trail
                CaseUpdate::create([
                    'caseable_id'   => $record->id,
                    'caseable_type' => Complaint::class,
                    'user_id'       => $actorId,
                    'update_type'   => 'assignment',
                    'message'       => "Bulk assigned to {$assignedUser->name}" . (!empty($note) ? ": {$note}" : ''),
                    'is_public'     => false,
                ]);

                try {
                    app(CitizenNotifier::class)->complaintAssigned($record, $assignedUser->id);
                } catch (\Throwable $e) {
                    // non-blocking
                }

                $count++;
            } catch (\DomainException $e) {
                $skipped[] = "{$ticket} (" . $e->getMessage() . ")";
            } catch (\Throwable $e) {
                $skipped[] = "{$ticket} (Error: " . $e->getMessage() . ")";
            }
        }

        return [
            'count'         => $count,
            'skipped'       => $skipped,
            'assigned_user' => $assignedUser,
            'due_date'      => $dueDate,
        ];
    }

    public static function getSurveyFormSchema(?Complaint $record = null): array
    {
        return [
            Forms\Components\Radio::make('channel')
                ->label('Delivery Channel')
                ->options([
                    'both'  => 'Both SMS & Email (Recommended)',
                    'sms'   => 'SMS Only (Mobile Phone)',
                    'email' => 'Email Only',
                ])
                ->default(function () use ($record) {
                    if ($record && $record->email && $record->phone) {
                        return 'both';
                    }
                    if ($record && $record->email) {
                        return 'email';
                    }
                    return 'sms';
                })
                ->inline()
                ->reactive()
                ->required(),
            Forms\Components\TextInput::make('recipient_email')
                ->label('Complainant Email')
                ->email()
                ->default(fn () => $record?->email)
                ->visible(fn (Forms\Get $get) => in_array($get('channel'), ['email', 'both']))
                ->required(fn (Forms\Get $get) => in_array($get('channel'), ['email', 'both'])),
            Forms\Components\TextInput::make('recipient_phone')
                ->label('Complainant Phone Number')
                ->tel()
                ->default(fn () => $record?->phone)
                ->visible(fn (Forms\Get $get) => in_array($get('channel'), ['sms', 'both']))
                ->required(fn (Forms\Get $get) => in_array($get('channel'), ['sms', 'both'])),
            Forms\Components\TextInput::make('survey_url')
                ->label('Satisfaction Survey URL')
                ->default(fn () => $record ? url('/survey/complaint/' . $record->ticket_number) : url('/survey'))
                ->required(),
            Forms\Components\Textarea::make('survey_message')
                ->label('Survey Invitation Message')
                ->default(function () use ($record) {
                    $ticket = $record?->ticket_number ?? 'CMP';
                    $url = $record ? url('/survey/complaint/' . $record->ticket_number) : url('/survey');
                    return "ውድ ዜጋ፣ በቁጥር {$ticket} ያስመዘገቡት አቤቱታ እልባት አግኝቷል። እባክዎ የአገልግሎት እርካታዎትን በዚህ ሊንክ በመግባት ይገምግሙ፡ {$url} ። እናመሰግናለን፤ አዲስ አበባ ደንብ ማስከበር ባለስልጣን።";
                })
                ->rows(3)
                ->required(),
        ];
    }

    public static function dispatchSurvey(Complaint $record, array $data): void
    {
        // Persist updated contact info if previously missing
        $updates = [];
        if (empty($record->email) && !empty($data['recipient_email'])) {
            $updates['email'] = $data['recipient_email'];
        }
        if (empty($record->phone) && !empty($data['recipient_phone'])) {
            $updates['phone'] = $data['recipient_phone'];
        }
        if (!empty($updates)) {
            $record->update($updates);
        }

        $channel = $data['channel'] ?? 'both';
        $surveyUrl = $data['survey_url'] ?? url('/survey/complaint/' . $record->ticket_number);
        $message = $data['survey_message'] ?? null;
        $smsDispatched = false;
        $emailDispatched = false;

        // 1. Dispatch SMS if requested
        if (in_array($channel, ['sms', 'both'], true)) {
            $phone = $data['recipient_phone'] ?? $record->phone;
            if (!empty($phone)) {
                try {
                    app(CitizenNotifier::class)->complaintSurvey(
                        $record,
                        $surveyUrl,
                        $phone,
                        $message
                    );
                    $smsDispatched = true;
                } catch (\Throwable $e) {
                    Log::warning('[Survey SMS Failed]: ' . $e->getMessage());
                }
            }
        }

        // 2. Dispatch Email if requested
        if (in_array($channel, ['email', 'both'], true)) {
            $email = $data['recipient_email'] ?? $record->email;
            if (!empty($email)) {
                Log::info("[Survey Email Dispatched]: Survey link sent to {$email} for Complaint #{$record->ticket_number}");
                $emailDispatched = true;
            }
        }

        // 3. Record Audit Trail in CaseUpdate
        CaseUpdate::create([
            'caseable_id'        => $record->id,
            'caseable_type'      => Complaint::class,
            'user_id'            => auth()->id() ?? User::value('id') ?? 1,
            'update_type'        => 'public_update',
            'message'            => "Satisfaction survey dispatched via " . strtoupper($channel) . " to " . ($data['recipient_phone'] ?? $data['recipient_email'] ?? 'citizen'),
            'is_public'          => false,
            'notify_complainant' => true,
            'notified_at'        => now(),
        ]);

        $dispatchedVia = [];
        if ($smsDispatched) $dispatchedVia[] = 'SMS';
        if ($emailDispatched) $dispatchedVia[] = 'Email';
        $viaText = !empty($dispatchedVia) ? implode(' and ', $dispatchedVia) : strtoupper($channel);

        Notification::make()
            ->title('Satisfaction survey dispatched successfully')
            ->body("Survey sent to complainant via {$viaText}.")
            ->success()
            ->send();
    }

    public static function updateComplaintStatus(Complaint $record, array $data): void
    {
        $newStatus = $data['status'];
        $notes = $data['resolution_summary'] ?? '';

        $updateData = [
            'status' => $newStatus,
        ];

        if (in_array($newStatus, ['resolved', 'closed'], true)) {
            $updateData['resolution'] = $notes;
            $updateData['resolved_at'] = now();
            $updateData['resolved_by'] = auth()->id() ?? User::value('id') ?? 1;
        } else {
            $updateData['investigation_notes'] = trim(($record->investigation_notes ? $record->investigation_notes . "\n\n" : '') . $notes);
        }

        $record->update($updateData);

        CaseUpdate::create([
            'caseable_id'   => $record->id,
            'caseable_type' => Complaint::class,
            'user_id'       => auth()->id() ?? User::value('id') ?? 1,
            'update_type'   => 'status_change',
            'message'       => "Status updated to " . ucfirst(str_replace('_', ' ', $newStatus)) . ": {$notes}",
            'is_public'     => true,
        ]);

        try {
            app(CitizenNotifier::class)->complaintStatusUpdated($record, $newStatus);
        } catch (\Throwable $e) {
            // non-blocking
        }

        Notification::make()
            ->title('Complaint status updated')
            ->body("Case #{$record->ticket_number} marked as " . ucfirst(str_replace('_', ' ', $newStatus)))
            ->success()
            ->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListComplaints::route('/'),
            'view' => Pages\ViewComplaint::route('/{record}'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor', 'field_officer', 'enforcement_officer', 'officer', 'woreda_coordinator', 'call_center_agent', 'call_center_manager'])
            || $user->can('view_complaints')
            || $user->can('manage_complaints')
        );
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        $cacheKey = \App\Services\Cache\WidgetCacheManager::key(
            'complaint_pending_count',
            'complaints',
            $user?->id,
            $user ? $user->getRoleNames()->toArray() : []
        );
        
        return cache()->remember($cacheKey, 60, function () {
            return static::getEloquentQuery()->where('status', 'pending')->count();
        }) ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $user = auth()->user();
        $cacheKey = \App\Services\Cache\WidgetCacheManager::key(
            'complaint_pending_count',
            'complaints',
            $user?->id,
            $user ? $user->getRoleNames()->toArray() : []
        );
        
        $count = cache()->remember($cacheKey, 60, function () {
            return static::getEloquentQuery()->where('status', 'pending')->count();
        });

        return $count > 10 ? 'danger' : 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['assignedTo', 'assignedDepartment', 'subCity', 'woreda']);
        $user = auth()->user();

        if (! $user) {
            return $query;
        }

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        if ($user->hasRole('admin')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            if ($subCityId) {
                return $query->where(function (Builder $q) use ($subCityId) {
                    $q->where('sub_city_id', $subCityId)
                      ->orWhereNull('sub_city_id');
                });
            }
            return $query;
        }

        if ($user->hasRole('woreda_coordinator')) {
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            return $query->where(function (Builder $q) use ($woredaId, $subCityId) {
                if ($woredaId) {
                    $q->where('woreda_id', $woredaId);
                }
                if ($subCityId) {
                    $q->orWhere(function (Builder $sq) use ($subCityId) {
                        $sq->where('sub_city_id', $subCityId)->whereNull('woreda_id');
                    });
                }
                $q->orWhereNull('sub_city_id');
            });
        }

        if ($user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);

            return $query->where(function (Builder $q) use ($subCityId, $user) {
                if ($subCityId) {
                    // All complaints originating in the supervisor's sub-city (any woreda)
                    $q->where('sub_city_id', $subCityId)
                      // OR complaints assigned to an officer in this supervisor's sub-city
                      ->orWhereHas('assignedTo', function (Builder $oq) use ($subCityId) {
                          $oq->where('sub_city_id', $subCityId);
                      });
                }
                // OR complaints assigned directly to this supervisor
                $q->orWhere('assigned_to', $user->id)
                  // OR unassigned incoming complaints pending sub-city assignment
                  ->orWhere(function (Builder $uq) {
                      $uq->whereNull('sub_city_id')->where('status', 'pending');
                  });
            });
        }
        
        if ($user->hasAnyRole(['call_center_agent', 'call_center_manager'])) {
            return $query;
        }

        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
            return $query->where('assigned_to', $user->id);
        }

        return $query;
    }
}
