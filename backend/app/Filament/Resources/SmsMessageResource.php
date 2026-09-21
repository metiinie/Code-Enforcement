<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SmsMessageResource\Pages;
use App\Models\SmsMessage;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class SmsMessageResource extends Resource
{
    protected static ?string $model = SmsMessage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?int $navigationSort = 99;

    public static function getNavigationGroup(): ?string
    {
        return __('Penalty & Action');
    }

    public static function getNavigationLabel(): string
    {
        return __('SMS Messages');
    }

    public static function getModelLabel(): string
    {
        return __('SMS Message');
    }

    public static function getPluralModelLabel(): string
    {
        return __('SMS Messages');
    }

    public static function canViewAny(): bool
    {
        return auth()->check() && auth()->user()->hasAnyRole(['super_admin', 'admin', 'supervisor', 'woreda_coordinator']);
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && !$user->hasRole('super_admin')) {
            if ($user->hasRole('admin') || $user->hasRole('supervisor')) {
                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                if ($subCityId) {
                    $query->whereHas('violator', function ($q) use ($subCityId) {
                        $q->where('sub_city_id', $subCityId);
                    });
                }
            } elseif ($user->hasRole('woreda_coordinator')) {
                $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
                if ($woredaId) {
                    $query->whereHas('violator', function ($q) use ($woredaId) {
                        $q->where('woreda_id', $woredaId);
                    });
                }
            } else {
                $query->where('id', 0); // Failsafe
            }
        }

        return $query;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['admin', 'super_admin']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\TextInput::make('to')->disabled(),
            Forms\Components\TextInput::make('template_key')->disabled(),
            Forms\Components\TextInput::make('status')->disabled(),
            Forms\Components\Textarea::make('body')->disabled()->columnSpanFull()->rows(6),
            Forms\Components\TextInput::make('provider_message_id')->disabled(),
            Forms\Components\Textarea::make('error')->disabled()->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('to')
                    ->label(__('To'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('template_key')
                    ->label(__('Template'))
                    ->badge(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'queued'    => 'gray',
                        'sent'      => 'warning',
                        'delivered' => 'success',
                        'failed'    => 'danger',
                        default     => 'secondary',
                    }),
                Tables\Columns\TextColumn::make('driver')
                    ->label(__('Driver'))
                    ->badge(),
                Tables\Columns\TextColumn::make('violator.full_name_am')
                    ->label(__('Violator'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('body')
                    ->label(__('Message'))
                    ->limit(60)
                    ->wrap(),
                Tables\Columns\TextColumn::make('sent_at')
                    ->label(__('Sent'))
                    ->dateTime()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('error')
                    ->label(__('Error'))
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'queued'    => __('Queued'),
                        'sent'      => __('Sent'),
                        'delivered' => __('Delivered'),
                        'failed'    => __('Failed'),
                    ]),
                Tables\Filters\SelectFilter::make('template_key')
                    ->options([
                        'penalty_receipt'    => __('Penalty Receipt'),
                        'warning_24h'        => __('24h Warning'),
                        'warning_3d'         => __('3-Day Warning'),
                        'payment_overdue'    => __('Overdue'),
                        'court_filed'        => __('Court Filed'),
                        'compliance_thanks'  => __('Thanks'),
                    ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSmsMessages::route('/'),
            'view'  => Pages\ViewSmsMessage::route('/{record}'),
        ];
    }
}
