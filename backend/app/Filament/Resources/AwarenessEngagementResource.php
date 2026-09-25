<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AwarenessEngagementResource\Pages;
use App\Filament\Resources\AwarenessEngagementResource\RelationManagers;
use App\Models\AwarenessEngagement;
use App\Models\SubCity;
use App\Models\Woreda;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction as TableViewAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AwarenessEngagementResource extends Resource
{
    protected static ?string $model = AwarenessEngagement::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('Engagement Logs');
    }

    public static function getModelLabel(): string
    {
        return __('Engagement Log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Engagement Logs');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Awareness Management');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()->hasAnyRole(['admin', 'super_admin', 'woreda_coordinator', 'field_officer', 'enforcement_officer']);
    }

    public static function canCreate(): bool
    {
        return auth()->user()->hasAnyRole(['field_officer', 'enforcement_officer', 'super_admin', 'admin', 'woreda_coordinator']);
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        if (auth()->user()->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        // Only creator can edit, and only if NOT yet submitted/approved
        // AND the campaign end date has not passed
        if (auth()->id() !== $record->created_by || !in_array($record->status, ['draft', 'rejected'])) {
            return false;
        }

        // Check campaign end date visibility constraint
        if ($record->campaign && $record->campaign->end_date && today()->gt($record->campaign->end_date)) {
            return false;
        }

        return true;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        // Super Admin and Admin (City Admin) can delete
        if (auth()->user()->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        // Creator (Field Role) can delete drafts/rejected if campaign end date hasn't passed
        if (auth()->id() === $record->created_by && in_array($record->status, ['draft', 'rejected'])) {
             if ($record->campaign && $record->campaign->end_date && today()->gt($record->campaign->end_date)) {
                return false;
            }
            return true;
        }

        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $locale = app()->getLocale();
        $subCityNameCol = in_array($locale, ['am', 'ti'], true) ? 'name_am' : ($locale === 'om' ? 'name_om' : 'name_en');
        $woredaNameCol = in_array($locale, ['am', 'ti'], true) ? 'name_am' : ($locale === 'om' ? 'name_om' : 'name_en');

        return $schema
            ->columns(1)
            ->schema([
                Section::make(__('Awareness Engagement Record'))
                    ->description(__('Fill in all required fields accurately for the engagement report.'))
                    ->icon('heroicon-m-document-text')
                    ->columns(2)
                    ->schema([
                        // ── Sub-Section: Objective & Strategy ──
                        Forms\Components\Select::make('campaign_id')
                            ->label(__('Select Active Campaign'))
                            ->options(function () {
                                $query = \App\Models\Campaign::active();
                                $user = auth()->user();
                                if (($user->hasAnyRole(['field_officer', 'enforcement_officer']) || $user->hasRole('woreda_coordinator')) && $user->woreda_id) {
                                    $query->where('woreda_id', $user->woreda_id);
                                }
                                return $query->pluck('name_am', 'id')->toArray();
                            })
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set) {
                                if ($state) {
                                    $campaign = \App\Models\Campaign::find($state);
                                    if ($campaign && $campaign->category) {
                                        $set('engagement_type', $campaign->category);
                                    }
                                }
                            }),

                        Forms\Components\Select::make('engagement_type')
                            ->label(__('Engagement Strategy'))
                            ->options([
                                'house_to_house'  => __('House to House'),
                                'coffee_ceremony' => __('Coffee Ceremony'),
                                'organization'    => __('Organization'),
                            ])
                            ->required()
                            ->live(),

                        Forms\Components\Select::make('violation_type')
                            ->label(__('Violation Type (የጥሰት አይነት)'))
                            ->options(AwarenessEngagement::violationLabels())
                            ->required(),

                        Forms\Components\TextInput::make('round_number')
                            ->label(__('Round'))
                            ->numeric()
                            ->default(1)
                            ->required(),

                        // ── Sub-Section: Dynamic Profiles (House-to-House) ──
                        Group::make([
                            Forms\Components\TextInput::make('citizen_name')
                                ->label(__('Citizen Name'))
                                ->placeholder(__('Full name as stated'))
                                ->required(),
                            Grid::make(2)
                                ->schema([
                                    Forms\Components\Select::make('citizen_gender')
                                        ->label(__('Gender'))
                                        ->options(['male' => __('Male'), 'female' => __('Female')])
                                        ->required(),
                                    Forms\Components\TextInput::make('citizen_age')
                                        ->label(__('Age'))
                                        ->numeric()
                                        ->suffix(__('years old')),
                                    Forms\Components\Hidden::make('citizen_registration_date')
                                        ->default(now()),
                                ]),
                        ])
                        ->columnSpanFull()
                        ->visible(fn (Get $get) => $get('engagement_type') === 'house_to_house'),

                        // ── Sub-Section: Dynamic Profiles (Coffee Ceremony) ──
                        Group::make([
                            Grid::make(2)
                                ->schema([
                                    Forms\Components\TextInput::make('headcount')
                                        ->label(__('Attendance Count'))
                                        ->numeric()
                                        ->required(),
                                    Forms\Components\TextInput::make('stakeholder_partner')
                                        ->label(__('Partner Stakeholder'))
                                        ->placeholder(__('e.g. Local Elders / Community Group')),
                                ]),
                        ])
                        ->columnSpanFull()
                        ->visible(fn (Get $get) => $get('engagement_type') === 'coffee_ceremony'),

                        // ── Sub-Section: Dynamic Profiles (Organization) ──
                        Group::make([
                            Forms\Components\Select::make('organization_type')
                                ->label(__('Organization Detail'))
                                ->options([
                                    'womens_association'    => __('Women\'s Association'),
                                    'youth_association'     => __('Youth Association'),
                                    'edir'                  => __('Edir'),
                                    'religious_institution' => __('Religious Institution'),
                                    'block_leaders'         => __('Block Leaders'),
                                    'peace_army'            => __('Peace Army'),
                                    'equb'                  => __('Equb'),
                                ])
                                ->required()
                                ->searchable(),
                            Grid::make(2)
                                ->schema([
                                    Forms\Components\TextInput::make('org_headcount_male')->label(__('Male Total'))->numeric(),
                                    Forms\Components\TextInput::make('org_headcount_female')->label(__('Female Total'))->numeric(),
                                ]),
                        ])
                        ->columnSpanFull()
                        ->visible(fn (Get $get) => $get('engagement_type') === 'organization'),

                        // ── Sub-Section: Participants Repeater (Coffee Ceremony) ──
                        Forms\Components\Repeater::make('attendees')
                            ->label(__('Additional Participants'))
                            ->relationship('attendees')
                            ->schema([
                                Forms\Components\TextInput::make('name_am')->label(__('Name'))->required(),
                                Forms\Components\Select::make('gender')->label(__('Gender'))
                                    ->options(['male' => __('Male'), 'female' => __('Female')])->required(),
                                Forms\Components\TextInput::make('age')->label(__('Age'))->numeric()->required(),
                            ])
                            ->columns(3)
                            ->columnSpanFull()
                            ->collapsed()
                            ->itemLabel(fn (array $state): ?string => $state['name_am'] ?? null)
                            ->visible(fn (Get $get) => $get('engagement_type') === 'coffee_ceremony'),

                        // ── Sub-Section: Geographic Location ──
                        Forms\Components\Select::make('sub_city_id')
                            ->label(__('Sub-City'))
                            ->options(function () use ($subCityNameCol) {
                                return SubCity::orderBy('name_am')->get()->mapWithKeys(function ($sc) use ($subCityNameCol) {
                                    $label = $sc->{$subCityNameCol} ?: ($sc->name_am ?: $sc->name_en);
                                    return [$sc->id => $label];
                                });
                            })
                            ->default(fn () => \App\Helpers\JurisdictionHelper::getSubCityId())
                            ->visible(fn () => auth()->user()->hasRole('super_admin'))
                            ->required(),

                        Forms\Components\TextInput::make('sub_city_display')
                            ->label(__('Sub-City'))
                            ->default(fn () => \App\Helpers\JurisdictionHelper::getSubCityName())
                            ->readOnly()
                            ->visible(fn () => !auth()->user()->hasRole('super_admin')),

                        Forms\Components\Hidden::make('sub_city_id')
                            ->default(fn () => \App\Helpers\JurisdictionHelper::getSubCityId())
                            ->visible(fn () => !auth()->user()->hasRole('super_admin')),

                        Forms\Components\Select::make('woreda_id')
                            ->label(__('Woreda'))
                            ->options(function () use ($woredaNameCol) {
                                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId();
                                if (!$subCityId) return [];
                                return Woreda::where('sub_city_id', $subCityId)
                                    ->orderBy('name_am')
                                    ->get()
                                    ->mapWithKeys(function ($w) use ($woredaNameCol) {
                                        $label = $w->{$woredaNameCol} ?: ($w->name_am ?: $w->name_en);
                                        return [$w->id => $label];
                                    });
                            })
                            ->default(fn () => \App\Helpers\JurisdictionHelper::getWoredaId())
                            ->visible(fn () => auth()->user()->hasRole('super_admin') || !\App\Helpers\JurisdictionHelper::getWoredaId())
                            ->required(),

                        Forms\Components\TextInput::make('woreda_display')
                            ->label(__('Woreda'))
                            ->default(fn () => Woreda::find(\App\Helpers\JurisdictionHelper::getWoredaId())?->name_am ?? '—')
                            ->readOnly()
                            ->visible(fn () => !auth()->user()->hasRole('super_admin') && \App\Helpers\JurisdictionHelper::getWoredaId()),

                        Forms\Components\Hidden::make('woreda_id')
                            ->default(fn () => \App\Helpers\JurisdictionHelper::getWoredaId())
                            ->visible(fn () => !auth()->user()->hasRole('super_admin') && \App\Helpers\JurisdictionHelper::getWoredaId()),

                        Forms\Components\TextInput::make('block_number')
                            ->label(__('Block No.')),

                        Forms\Components\DateTimePicker::make('session_datetime')
                            ->label(__('Session Date & Time'))
                            ->default(now())
                            ->required(),

                        // ── Sub-Section: Media & Verification ──
                        Grid::make(2)
                            ->columnSpanFull()
                            ->schema([
                                Forms\Components\ViewField::make('officer_signature')
                                    ->label(__('Officer Signature'))
                                    ->view('filament.forms.components.offline-signature')
                                    ->required(),
                                Forms\Components\ViewField::make('violation_photo_path')
                                    ->label(__('Evidence Photos'))
                                    ->view('filament.forms.components.offline-photo'),
                            ]),

                        Forms\Components\Textarea::make('final_description')
                            ->label(__('Final Description'))
                            ->placeholder(__('Enter any additional details or final description about the engagement'))
                            ->nullable()
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('rejection_note')
                            ->label(__('Rejection Reason'))
                            ->visible(fn ($record) => $record && $record->status === 'rejected')
                            ->readOnly()
                            ->columnSpanFull()
                            ->helperText(__('This note was provided by the coordinator during rejection.')),
                    ]),

                Forms\Components\Hidden::make('created_by')->default(fn() => auth()->id()),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['subCity', 'woreda', 'campaign', 'createdBy']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                $query->with(['subCity', 'woreda', 'campaign', 'createdBy']);
                $user = auth()->user();
                if ($user->hasRole('super_admin')) {
                    return $query;
                }

                if ($user->hasRole('admin')) {
                    $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                    return $query->where(function ($q) use ($user, $subCityId) {
                        $q->where('created_by', $user->id);
                        if ($subCityId) {
                            $q->orWhere('sub_city_id', $subCityId);
                        }
                    });
                }

                if ($user->hasRole('woreda_coordinator')) {
                    $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
                    return $query->where(function ($q) use ($user, $woredaId) {
                        $q->where('created_by', $user->id);
                        if ($woredaId) {
                            $q->orWhere(function ($sub) use ($woredaId) {
                                $sub->where('woreda_id', $woredaId)
                                    ->whereIn('status', ['submitted', 'approved', 'rejected']);
                            });
                        }
                    });
                }

                // Field roles see their own logs always
                if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'paramilitary', 'field'])) {
                    return $query->where('created_by', $user->id);
                }

                // Fallback: creator always sees what they created
                return $query->where('created_by', $user->id);
            })
            ->columns([
                Tables\Columns\TextColumn::make('engagement_code')
                    ->label(__('Code'))
                    ->searchable()
                    ->copyable()
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('engagement_type')
                    ->label(__('Strategy'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'house_to_house'  => __('House to House'),
                        'coffee_ceremony' => __('Coffee Ceremony'),
                        'organization'    => __('Organization'),
                        default           => $state ? ucfirst(str_replace('_', ' ', $state)) : '—',
                    })
                    ->color(fn ($state) => match ($state) {
                        'house_to_house'  => 'info',
                        'coffee_ceremony' => 'warning',
                        'organization'    => 'success',
                        default           => 'gray',
                    }),

                Tables\Columns\TextColumn::make('campaign.name_am')
                    ->label(__('Campaign'))
                    ->searchable()
                    ->limit(25),

                Tables\Columns\TextColumn::make('violation_type')
                    ->label(__('Violation Type'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => AwarenessEngagement::violationLabels()[$state] ?? ucfirst(str_replace('_', ' ', $state ?? '')))
                    ->color('primary')
                    ->limit(24),

                Tables\Columns\TextColumn::make('reach')
                    ->label(__('Citizens Reached'))
                    ->state(function (AwarenessEngagement $record): int {
                        if ($record->engagement_type === 'house_to_house') {
                            return 1;
                        }
                        if ($record->engagement_type === 'coffee_ceremony') {
                            return (int) ($record->headcount ?? 0);
                        }
                        if ($record->engagement_type === 'organization') {
                            return (int) (($record->org_headcount_male ?? 0) + ($record->org_headcount_female ?? 0));
                        }
                        return 0;
                    })
                    ->numeric()
                    ->alignRight()
                    ->weight(\Filament\Support\Enums\FontWeight::Bold),

                Tables\Columns\TextColumn::make('subCity.name_am')
                    ->label(__('Sub-City'))
                    ->toggleable(),

                Tables\Columns\TextColumn::make('woreda.name_am')
                    ->label(__('Woreda'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('createdBy.name')
                    ->label(__('Created By'))
                    ->toggleable(),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'draft'     => __('Draft'),
                        'submitted' => __('Pending Review'),
                        'approved'  => __('Approved'),
                        'rejected'  => __('Rejected'),
                        default     => ucfirst($state ?? ''),
                    })
                    ->color(fn ($state) => match ($state) {
                        'draft'     => 'gray',
                        'submitted' => 'warning',
                        'approved'  => 'success',
                        'rejected'  => 'danger',
                        default     => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('session_datetime')
                    ->label(__('Date & Time'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('engagement_type')
                    ->label(__('Strategy'))
                    ->options([
                        'house_to_house'  => __('House to House'),
                        'coffee_ceremony' => __('Coffee Ceremony'),
                        'organization'    => __('Organization'),
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'draft'     => __('Draft'),
                        'submitted' => __('Pending Review'),
                        'approved'  => __('Approved'),
                        'rejected'  => __('Rejected'),
                    ]),
                Tables\Filters\SelectFilter::make('violation_type')
                    ->label(__('Violation Type'))
                    ->options(AwarenessEngagement::violationLabels()),
                Tables\Filters\SelectFilter::make('campaign_id')
                    ->label(__('Campaign'))
                    ->relationship('campaign', 'name_am'),
                Tables\Filters\SelectFilter::make('sub_city_id')
                    ->label(__('Sub-City'))
                    ->relationship('subCity', 'name_am')
                    ->visible(fn () => auth()->user()->hasRole('super_admin')),
            ])
            ->actions([
                // 1. Submit for Approval (Draft/Rejected -> Submitted)
                Action::make('submit')
                    ->label(__('Submit'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn($record) => 
                        in_array($record->status, ['draft', 'rejected']) && 
                        (auth()->id() === $record->created_by || auth()->user()->hasAnyRole(['admin', 'super_admin'])) &&
                        (!$record->campaign || !$record->campaign->end_date || today()->lte($record->campaign->end_date))
                    )
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->update([
                            'status' => 'submitted',
                            'rejection_note' => null,
                        ]);
                        Notification::make()->title(__('Logged and submitted for approval.'))->success()->send();
                    }),

                // 2. Approve (Submitted/Draft -> Approved)
                Action::make('approve')
                    ->label(__('Approve'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn($record) => 
                        in_array($record->status, ['submitted', 'draft']) && 
                        auth()->user()->hasAnyRole(['admin', 'woreda_coordinator', 'super_admin'])
                    )
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->update([
                            'status' => 'approved',
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);
                        Notification::make()->title(__('Engagement record approved.'))->success()->send();
                    }),

                // 3. Reject (Submitted/Draft -> Rejected)
                Action::make('reject')
                    ->label(__('Reject'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn($record) => 
                        in_array($record->status, ['submitted', 'draft']) && 
                        auth()->user()->hasAnyRole(['admin', 'woreda_coordinator', 'super_admin'])
                    )
                    ->form([
                        Forms\Components\Textarea::make('rejection_note')
                            ->label(__('Rejection Reason'))
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'status' => 'rejected',
                            'rejection_note' => $data['rejection_note'],
                        ]);
                        Notification::make()->title(__('Record rejected and sent back.'))->danger()->send();
                    }),

                TableViewAction::make(),
                EditAction::make()
                    ->visible(fn($record) => static::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn($record) => static::canDelete($record)),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\VolunteerTipsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListAwarenessEngagements::route('/'),
            'create' => Pages\CreateAwarenessEngagement::route('/create'),
            'view'   => Pages\ViewAwarenessEngagement::route('/{record}'),
            'edit'   => Pages\EditAwarenessEngagement::route('/{record}/edit'),
        ];
    }
}
