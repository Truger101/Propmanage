<?php

namespace App\Filament\Resources\Expenses\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('property_id')
                    ->relationship('property', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('rental_unit_id', null)),
                Select::make('rental_unit_id')
                    ->relationship(
                        'rentalUnit',
                        'unit_number',
                        modifyQueryUsing: fn (Builder $query, Get $get): Builder => $query
                            ->whereHas('property', fn (Builder $propertyQuery): Builder => $propertyQuery
                                ->whereKey($get('property_id'))),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Select::make('category')
                    ->options([
                        'maintenance' => 'Maintenance',
                        'repairs' => 'Repairs',
                        'utilities' => 'Utilities',
                        'operations_supervisor' => 'Operations Supervisor',
                        'taxes' => 'Taxes',
                        'other' => 'Other',
                    ])
                    ->required(),
                TextInput::make('title')
                    ->required()
                    ->maxLength(120),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(1),
                DatePicker::make('spent_at')
                    ->default(now())
                    ->required(),
            ]);
    }
}
