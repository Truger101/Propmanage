<?php

namespace App\Filament\Resources\Leases\Tables;

use App\Models\Lease;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LeasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tenant.full_name')
                    ->searchable(),
                TextColumn::make('rentalUnit.unit_number')
                    ->label('Unit'),
                TextColumn::make('monthly_rent')
                    ->money(fn (): string => auth()->user()?->currency ?? 'KES')
                    ->sortable(),
                TextColumn::make('arrears')
                    ->label('Total Arrears')
                    ->state(fn (Lease $record): float => $record->totalArrearsAsOf())
                    ->money(fn (): string => auth()->user()?->currency ?? 'KES')
                    ->color(fn (float $state): string => $state > 0 ? 'danger' : 'success'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update', Lease::class),
                Action::make('endLease')
                    ->label('End Lease')
                    ->icon(Heroicon::OutlinedArrowRightOnRectangle)
                    ->color('danger')
                    ->authorize('update', Lease::class)
                    ->visible(fn (Lease $record): bool => $record->status === 'active' && (auth()->user()?->canManageProperties() ?? false))
                    ->schema([
                        DatePicker::make('end_date')
                            ->default(now())
                            ->required(),
                    ])
                    ->action(fn (Lease $record, array $data) => $record->update([
                        'status' => 'ended',
                        'end_date' => $data['end_date'],
                    ])),
            ]);
    }
}
