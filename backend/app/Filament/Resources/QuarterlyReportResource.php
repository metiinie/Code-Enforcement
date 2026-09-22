<?php

namespace App\Filament\Resources;

use App\Models\QuarterlyReport;
use App\Models\Department;
use App\Models\User;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use App\Filament\Resources\QuarterlyReports\Pages;

class QuarterlyReportResource extends Resource
{
    protected static ?string $model = QuarterlyReport::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('Quarterly Reports');
    }

    public static function getModelLabel(): string
    {
        return __('Quarterly Report');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Quarterly Reports');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->schema([
            \Filament\Schemas\Components\Section::make(__('Report Identity'))
                ->schema([
                    \Filament\Forms\Components\TextInput::make('title')
                        ->label(__('Report Title'))
                        ->required()
                        ->maxLength(255),

                    \Filament\Forms\Components\Select::make('quarter')
                        ->label(__('Quarter'))
                        ->options([
                            'Q1' => __('Q1 (January–March)'),
                            'Q2' => __('Q2 (April–June)'),
                            'Q3' => __('Q3 (July–September)'),
                            'Q4' => __('Q4 (October–December)'),
                        ])
                        ->required(),

                    \Filament\Forms\Components\TextInput::make('year')
                        ->label(__('Year'))
                        ->numeric()
                        ->required()
                        ->default(date('Y'))
                        ->minValue(2020)
                        ->maxValue(2099),

                    \Filament\Forms\Components\DatePicker::make('period_start')
                        ->label(__('Period Start')),

                    \Filament\Forms\Components\DatePicker::make('period_end')
                        ->label(__('Period End')),

                    \Filament\Forms\Components\Select::make('department_id')
                        ->label(__('Department (if specific)'))
                        ->options(fn () => Department::pluck('name_en', 'id'))
                        ->nullable()
                        ->placeholder(__('All Departments')),
                ])->columns(1),

            \Filament\Schemas\Components\Section::make(__('Statistics'))
                ->schema([
                    \Filament\Forms\Components\TextInput::make('total_complaints')
                        ->label(__('Total Complaints'))
                        ->numeric()
                        ->default(0),

                    \Filament\Forms\Components\TextInput::make('resolved_complaints')
                        ->label(__('Resolved Complaints'))
                        ->numeric()
                        ->default(0),

                    \Filament\Forms\Components\TextInput::make('pending_complaints')
                        ->label(__('Pending Complaints'))
                        ->numeric()
                        ->default(0),

                    \Filament\Forms\Components\TextInput::make('total_tips')
                        ->label(__('Total Tips Received'))
                        ->numeric()
                        ->default(0),

                    \Filament\Forms\Components\TextInput::make('verified_tips')
                        ->label(__('Verified Tips'))
                        ->numeric()
                        ->default(0),

                    \Filament\Forms\Components\TextInput::make('total_escalations')
                        ->label(__('Total Escalations'))
                        ->numeric()
                        ->default(0),
                ])->columns(1),

            \Filament\Schemas\Components\Section::make(__('Report Content'))
                ->schema([
                    \Filament\Forms\Components\Textarea::make('summary')
                        ->label(__('Executive Summary'))
                        ->rows(4)
                        ->columnSpanFull(),

                    \Filament\Forms\Components\Textarea::make('recommendations')
                        ->label(__('Recommendations'))
                        ->rows(4)
                        ->columnSpanFull(),

                    \Filament\Forms\Components\Select::make('prepared_by')
                        ->label(__('Prepared By'))
                        ->options(fn () => User::pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),

                    \Filament\Forms\Components\Select::make('approved_by')
                        ->label(__('Approved By'))
                        ->options(fn () => User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'director']))->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),

                    \Filament\Forms\Components\Select::make('status')
                        ->label(__('Report Status'))
                        ->options([
                            'draft' => __('Draft'),
                            'under_review' => __('Under Review'),
                            'approved' => __('Approved'),
                            'published' => __('Published'),
                        ])
                        ->default('draft')
                        ->required(),

                    \Filament\Forms\Components\FileUpload::make('report_file')
                        ->label(__('Attach Report File (PDF)'))
                        ->directory('quarterly-reports')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(20480),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label(__('Report Title'))
                    ->searchable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('quarter')
                    ->label(__('Quarter'))
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('year')
                    ->label(__('Year'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_complaints')
                    ->label(__('Complaints')),

                Tables\Columns\TextColumn::make('resolved_complaints')
                    ->label(__('Resolved'))
                    ->color('success'),

                Tables\Columns\TextColumn::make('pending_complaints')
                    ->label(__('Pending'))
                    ->color('warning'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'draft' => 'gray',
                        'under_review' => 'warning',
                        'approved' => 'success',
                        'published' => 'info',
                        default => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('preparedBy.name')
                    ->label(__('Prepared By'))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created'))
                    ->date()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('quarter')->options([
                    'Q1' => __('Q1'),
                    'Q2' => __('Q2'),
                    'Q3' => __('Q3'),
                    'Q4' => __('Q4'),
                ]),
                SelectFilter::make('status')->options([
                    'draft' => __('Draft'),
                    'under_review' => __('Under Review'),
                    'approved' => __('Approved'),
                    'published' => __('Published'),
                ]),
            ])
            ->actions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\ViewAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuarterlyReports::route('/'),
            'create' => Pages\CreateQuarterlyReport::route('/create'),
            'view' => Pages\ViewQuarterlyReport::route('/{record}'),
            'edit' => Pages\EditQuarterlyReport::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'woreda_coordinator'])
            || $user->hasRole('supervisor')
            || $user->can('view_reports')
        );
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'woreda_coordinator'])
            || $user->hasRole('supervisor')
            || $user->can('manage_reports')
        );
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        if ($user->hasRole('woreda_coordinator')) {
            return $record->prepared_by === $user->id;
        }

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin'])
            || $user->hasRole('supervisor')
            || $user->can('manage_reports')
        );
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();

        if ($user->hasRole('woreda_coordinator')) {
            return $record->prepared_by === $user->id;
        }

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_reports'));
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && $user->hasRole('woreda_coordinator')) {
            // Woreda Coordinator only sees their own reports
            $query->where('prepared_by', $user->id);
        }

        return $query;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }
}
