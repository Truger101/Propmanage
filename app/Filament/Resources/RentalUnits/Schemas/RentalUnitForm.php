<?php

namespace App\Filament\Resources\RentalUnits\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RentalUnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('property_id')
                    ->relationship(
                        'property',
                        'name',
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('unit_number')
                    ->required()
                    ->maxLength(50),
                TextInput::make('unit_type')
                    ->placeholder('e.g. 1BR, Bedsitter, Shop'),
                TextInput::make('monthly_rent')
                    ->required()
                    ->numeric()
                    ->prefix(fn (): string => auth()->user()?->currency ?? 'KES'),
                TextInput::make('deposit_amount')
                    ->numeric()
                    ->default(0.0),
                Select::make('status')
                    ->options([
                        'vacant' => 'Vacant',
                        'occupied' => 'Occupied',
                        'maintenance' => 'Maintenance',
                    ])
                    ->required()
                    ->default('vacant'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
