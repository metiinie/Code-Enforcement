<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ComplaintResource;
use App\Models\Complaint;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Actions\Action;

class LatestComplaintsWidget extends BaseWidget
{
    protected static bool $isLazy = false;
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return ComplaintResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Latest Incoming Complaints / የቅርብ ጊዜ አቤቱታዎች'))
            ->query(
                ComplaintResource::getEloquentQuery()->latest()->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('ticket_number')
                    ->label(__('Ticket #'))
                    ->weight('bold')
                    ->copyable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('full_name')
                    ->label(__('Citizen Name'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('complaint_type')
                    ->label(__('Type'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'harassment' => 'Harassment',
                        'corruption' => 'Corruption',
                        'service_delay' => 'Service Delay',
                        'wrongful_conduct' => 'Wrongful Conduct',
                        'bribery' => 'Bribery',
                        'discrimination' => 'Discrimination',
                        'property_dispute' => 'Property Dispute',
                        'illegal_trade' => 'Illegal Trade',
                        'misconduct' => 'Misconduct',
                        'other' => 'Other',
                        default => ucfirst(str_replace('_', ' ', $state ?? '—')),
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'pending' => 'secondary',
                        'assigned' => 'info',
                        'in_progress' => 'warning',
                        'resolved' => 'success',
                        'closed' => 'gray',
                        'escalated' => 'danger',
                        default => 'secondary',
                    })
                    ->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state ?? '—'))),

                Tables\Columns\TextColumn::make('priority')
                    ->label(__('Priority'))
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'low' => 'secondary',
                        'medium' => 'info',
                        'high' => 'warning',
                        'critical', 'urgent' => 'danger',
                        default => 'secondary',
                    })
                    ->formatStateUsing(fn ($state) => ucfirst($state ?? '—')),

                Tables\Columns\TextColumn::make('subCity.name_en')
                    ->label(__('Sub-City'))
                    ->default('—'),

                Tables\Columns\TextColumn::make('woreda.name_en')
                    ->label(__('Woreda'))
                    ->default('—'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Submitted'))
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label(__('View'))
                    ->icon('heroicon-o-eye')
                    ->url(fn (Complaint $record) => ComplaintResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated(false);
    }
}
