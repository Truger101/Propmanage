<?php

namespace App\Filament\Resources\RentPayments\Tables;

use App\Models\RentPayment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RentPaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('lease.display_title')
                    ->label('Lease')
                    ->searchable(),
                TextColumn::make('amount_paid')
                    ->money(fn (): string => auth()->user()?->currency ?? 'KES')
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->date()
                    ->sortable(),
                TextColumn::make('billing_period')
                    ->searchable(),
                TextColumn::make('payment_method')
                    ->searchable(),
                TextColumn::make('reference_code')
                    ->searchable(),
                TextColumn::make('notes')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update', RentPayment::class)
                    ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorize('deleteAny', RentPayment::class)
                        ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
                ]),
            ]);
    }
}
