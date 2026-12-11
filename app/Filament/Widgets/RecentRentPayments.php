<?php

namespace App\Filament\Widgets;

use App\Models\RentPayment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentRentPayments extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => RentPayment::query()
                ->with(['lease.tenant', 'lease.rentalUnit.property'])
                ->latest('paid_at')
                ->limit(10))
            ->columns([
                TextColumn::make('paid_at')
                    ->label('Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('lease.tenant.full_name')
                    ->label('Tenant')
                    ->searchable(),
                TextColumn::make('lease.rentalUnit.property.name')
                    ->label('Property')
                    ->searchable(),
                TextColumn::make('lease.rentalUnit.unit_number')
                    ->label('Unit')
                    ->searchable(),
                TextColumn::make('amount_paid')
                    ->money(fn (): string => auth()->user()?->currency ?? 'KES')
                    ->sortable(),
                TextColumn::make('billing_period')
                    ->searchable(),
            ])
            ->filters([]);
    }
}
