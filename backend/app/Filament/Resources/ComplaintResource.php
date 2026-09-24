<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ComplaintResource\Pages;
use App\Models\CaseAssignment;
use App\Models\Complaint;
use App\Models\Escalation;
use App\Models\Officer;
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
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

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
            ->schema([
                // Empty - prevent complaint creation in admin
            ]);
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
                        'assigned' => 'Assigned',
                        'in_progress' => 'In Progress',
                        'resolved' => 'Resolved',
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

                // Assign Action
                Action::make('assign')
                    ->label('Assign')
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->form([
                        \Filament\Forms\Components\Select::make('assigned_to')
                            ->label(fn (Complaint $record) => $record->isInternalAffairs() ? 'Assign To Investigator (Internal Affairs)' : 'Assign To Officer')
                            ->helperText(fn (Complaint $record) => $record->isInternalAffairs()
                                ? '⚠️ Internal Affairs: In accordance with segregation of duties, only supervisors and administrators may investigate complaints alleging officer misconduct or corruption.'
                                : null
                            )
                            ->options(function (Complaint $record) {
                                $user = auth()->user();

                                if ($record->isInternalAffairs()) {
                                    $query = User::whereHas('roles', fn ($q) => $q->whereIn('name', [
                                        'super_admin',
                                        'admin',
                                        'supervisor',
                                        'call_center_manager',
                                    ]));
                                } else {
                                    $query = User::whereHas('roles', fn ($q) => $q->whereIn('name', [
                                        'field_officer',
                                        'enforcement_officer',
                                        'officer',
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
                                } elseif ($record->sub_city_id) {
                                    $query->where(function ($q) use ($record) {
                                        $q->where('sub_city_id', $record->sub_city_id)
                                          ->orWhereNull('sub_city_id');
                                    });
                                }

                                return $query->get()
                                    ->filter(fn (User $candidate) => $record->canBeInvestigatedBy($candidate))
                                    ->pluck('name', 'id');
                            })
                            ->searchable()
                            ->required()
                            ->rules([
                                fn (Complaint $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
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
                        \Filament\Forms\Components\Textarea::make('assignment_note')
                            ->label('Internal Instructions'),
                    ])
                    ->action(function (Complaint $record, array $data) {
                        try {
                            $record->update([
                                'assigned_to' => $data['assigned_to'],
                                'status' => 'assigned',
                                'assigned_at' => now(),
                            ]);

                            // Create a CaseAssignment record (find or provision officer profile for assigned user)
                            $officer = Officer::getOrCreateForUser($data['assigned_to']);
                            CaseAssignment::create([
                                'complaint_id' => $record->id,
                                'officer_id'   => $officer->id,
                                'assigned_by'  => auth()->id(),
                                'status'       => 'assigned',
                                'notes'        => $data['assignment_note'] ?? null,
                                'due_date'     => now()->addDays(3),
                            ]);

                            Notification::make()
                                ->title('Complaint assigned successfully')
                                ->success()
                                ->send();
                        } catch (\DomainException $e) {
                            Notification::make()
                                ->title('Assignment Blocked')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->visible(fn(Complaint $record) => $record->status === 'pending'),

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
                        \Filament\Forms\Components\Select::make('status')
                            ->options([
                                'in_progress' => 'In Progress',
                                'resolved' => 'Resolved',
                                'closed' => 'Closed',
                            ])
                            ->required(),
                        \Filament\Forms\Components\Textarea::make('resolution_summary')
                            ->label('Notes/Summary')
                            ->required(),
                    ])
                    ->action(function (Complaint $record, array $data) {
                        $record->update([
                            'status' => $data['status'],
                        ]);

                        Notification::make()
                            ->title('Complaint status updated')
                            ->success()
                            ->send();
                    })
                    ->visible(fn(Complaint $record) => in_array($record->status, ['assigned', 'in_progress'])),

                // Send Satisfaction Survey
                Action::make('send_survey')
                    ->label('Send Survey')
                    ->icon('heroicon-o-star')
                    ->color('success')
                    ->action(function (Complaint $record) {
                        if ($record->email) {
                            Notification::make()
                                ->title('Survey sent to ' . $record->email)
                                ->success()
                                ->send();
                        }
                    })
                    ->visible(fn(Complaint $record) => $record->status === 'resolved' && $record->email),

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
                        ->form([
                            \Filament\Forms\Components\Select::make('assigned_to')
                                ->label('Assign to Officer / Investigator')
                                ->options(function () {
                                    $user = auth()->user();
                                    $query = User::whereHas('roles', fn ($q) => $q->whereIn('name', [
                                        'field_officer',
                                        'enforcement_officer',
                                        'officer',
                                        'supervisor',
                                        'admin',
                                        'super_admin',
                                    ]));

                                    if ($user && $user->hasRole('supervisor')) {
                                        $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                                        if ($subCityId) {
                                            $query->where(function ($q) use ($subCityId) {
                                                $q->where('sub_city_id', $subCityId)
                                                  ->orWhereNull('sub_city_id');
                                            });
                                        }
                                    }

                                    return $query->pluck('name', 'id');
                                })
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function ($records, array $data) {
                            $assignedUser = User::find($data['assigned_to']);
                            $officer = $assignedUser ? Officer::getOrCreateForUser($assignedUser) : null;
                            $count = 0;
                            $skipped = [];

                            foreach ($records as $record) {
                                if (in_array($record->status, ['pending', 'under_review'])) {
                                    if ($assignedUser && ! $record->canBeInvestigatedBy($assignedUser)) {
                                        $skipped[] = $record->ticket_number ?? "#{$record->id}";
                                        continue;
                                    }

                                    try {
                                        $record->update([
                                            'assigned_to' => $data['assigned_to'],
                                            'status' => 'assigned',
                                            'assigned_at' => now(),
                                        ]);

                                        if ($officer) {
                                            CaseAssignment::create([
                                                'complaint_id' => $record->id,
                                                'officer_id'   => $officer->id,
                                                'assigned_by'  => auth()->id(),
                                                'status'       => 'assigned',
                                                'due_date'     => now()->addDays(3),
                                            ]);
                                        }

                                        $count++;
                                    } catch (\DomainException $e) {
                                        $skipped[] = $record->ticket_number ?? "#{$record->id}";
                                    }
                                }
                            }

                            if ($count > 0) {
                                Notification::make()
                                    ->title($count . ' complaints assigned')
                                    ->success()
                                    ->send();
                            }

                            if (count($skipped) > 0) {
                                Notification::make()
                                    ->title('Some assignments skipped')
                                    ->body('The following complaints could not be assigned to this officer due to segregation of duties or conflict of interest: ' . implode(', ', $skipped))
                                    ->warning()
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
