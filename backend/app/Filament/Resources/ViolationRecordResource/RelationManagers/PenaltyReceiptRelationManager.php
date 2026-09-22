<?php

namespace App\Filament\Resources\ViolationRecordResource\RelationManagers;

use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class PenaltyReceiptRelationManager extends RelationManager
{
    protected static string $relationship = 'penaltyReceipts';

    protected static ?string $recordTitleAttribute = 'receipt_number';

    public function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\TextInput::make('receipt_number')
                ->label(__('Receipt Number'))
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(50),
            Forms\Components\DatePicker::make('issued_date')
                ->label(__('Issued Date'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->default(now())
                ->required()
                ->live()
                ->afterStateUpdated(function (Set $set, $state) {
                    if ($state) {
                        $set('payment_deadline', \Carbon\Carbon::parse($state)->addDays(3)->toDateString());
                    }
                }),
            Forms\Components\TimePicker::make('issued_time')
                ->label(__('Time'))
                ->seconds(false),
            Forms\Components\TextInput::make('fine_amount')
                ->label(__('Fine Amount (Birr)'))
                ->numeric()
                ->prefix('ETB')
                ->minValue(0)
                ->required()
                ->default(fn (RelationManager $livewire) => $livewire->ownerRecord->fine_amount ?? 0),
            Forms\Components\DatePicker::make('payment_deadline')
                ->label(__('Payment Deadline (3 days)'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->required(),
            Forms\Components\Select::make('payment_status')
                ->label(__('Payment Status'))
                ->options([
                    'pending' => __('Pending'),
                    'paid' => __('Paid'),
                    'overdue' => __('Overdue'),
                    'court_filed' => __('Court Filed'),
                    'court_paid' => __('Court Paid'),
                ])
                ->default('pending')
                ->required()
                ->live(),
            Forms\Components\DatePicker::make('paid_date')
                ->label(__('Paid Date'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->visible(fn (Get $get) => in_array($get('payment_status'), ['paid', 'court_paid'])),
            Forms\Components\TextInput::make('paid_amount')
                ->label(__('Paid Amount'))
                ->numeric()
                ->prefix('ETB')
                ->minValue(0)
                ->visible(fn (Get $get) => in_array($get('payment_status'), ['paid', 'court_paid'])),
            Forms\Components\Toggle::make('is_court_case')
                ->label(__('Court Case'))
                ->live()
                ->visible(fn (Get $get) => in_array($get('payment_status'), ['court_filed', 'court_paid'])),
            Forms\Components\TextInput::make('court_fine_amount')
                ->label(__('Court Fine (2x)'))
                ->numeric()
                ->prefix('ETB')
                ->hint(__('Double the original fine'))
                ->visible(fn (Get $get) => $get('is_court_case')),
            Forms\Components\DatePicker::make('court_filed_date')
                ->label(__('Court Filed Date'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->visible(fn (Get $get) => $get('is_court_case')),
            Forms\Components\Toggle::make('receipt_refused')
                ->label(__('Violator Refused Receipt'))
                ->live(),
            Forms\Components\Select::make('issued_by')
                ->label(__('Issued By'))
                ->options(User::pluck('name', 'id'))
                ->searchable()
                ->default(auth()->id())
                ->required(),
            Forms\Components\Select::make('witness_officer_1')
                ->label(__('Witness Officer 1'))
                ->options(User::pluck('name', 'id'))
                ->searchable()
                ->visible(fn (Get $get) => $get('receipt_refused')),
            Forms\Components\Select::make('witness_officer_2')
                ->label(__('Witness Officer 2'))
                ->options(User::pluck('name', 'id'))
                ->searchable()
                ->visible(fn (Get $get) => $get('receipt_refused')),
            Forms\Components\Select::make('witness_officer_3')
                ->label(__('Witness Officer 3'))
                ->options(User::pluck('name', 'id'))
                ->searchable()
                ->visible(fn (Get $get) => $get('receipt_refused')),
            Forms\Components\Textarea::make('notes')
                ->label(__('Notes'))
                ->maxLength(5000)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('receipt_number')
                    ->label(__('Receipt #'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('fine_amount')
                    ->label(__('Fine'))
                    ->money('ETB'),
                Tables\Columns\TextColumn::make('issued_date')
                    ->label(__('Issued'))
                    ->date(),
                Tables\Columns\TextColumn::make('payment_deadline')
                    ->label(__('Deadline'))
                    ->date(),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label(__('Payment'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => __('Pending'),
                        'paid' => __('Paid'),
                        'overdue' => __('Overdue'),
                        'court_filed' => __('Court Filed'),
                        'court_paid' => __('Court Paid'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'paid' => 'success',
                        'overdue' => 'danger',
                        'court_filed' => 'danger',
                        'court_paid' => 'success',
                        default => 'secondary',
                    }),
                Tables\Columns\IconColumn::make('receipt_refused')
                    ->label(__('Refused'))
                    ->boolean()
                    ->trueIcon('heroicon-o-x-circle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),
                Tables\Columns\TextColumn::make('authority_share')
                    ->label(__('Authority 60%'))
                    ->money('ETB')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('city_finance_share')
                    ->label(__('City 40%'))
                    ->money('ETB')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('Issue Receipt'))
                    ->visible(function () {
                        $user = auth()->user();
                        $hasPermission = $user?->hasRole('admin')
                            || $user?->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])
                            || $user?->can('issue_penalty_receipts')
                            || $user?->can('manage_penalty_action');

                        if (! $hasPermission) {
                            return false;
                        }

                        $hasActiveReceipt = $this->ownerRecord
                            ->penaltyReceipts()
                            ->whereIn('payment_status', ['pending', 'overdue'])
                            ->exists();

                        return ! $hasActiveReceipt;
                    }),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn () => auth()->user()?->hasRole('admin')
                        || auth()->user()?->hasRole('supervisor')
                        || auth()->user()?->can('manage_penalty_action')
                        || auth()->user()?->can('track_payments')),
                DeleteAction::make()
                    ->visible(fn () => auth()->user()?->hasRole('admin')
                        || auth()->user()?->can('manage_penalty_action')),
            ]);
    }
}
