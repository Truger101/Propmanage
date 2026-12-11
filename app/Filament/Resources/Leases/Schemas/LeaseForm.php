<?php

namespace App\Filament\Resources\Leases\Schemas;

use App\Models\RentalUnit;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class LeaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('rental_unit_id')
                    ->label('Rental Unit')
                    ->relationship(
                        'rentalUnit',
                        'unit_number',
                        modifyQueryUsing: function (Builder $query, Get $get, string $operation): Builder {
                            $query->where(function (Builder $unitQuery) use ($get, $operation): void {
                                $unitQuery->where('status', 'vacant');

                                if ($operation === 'edit' && filled($selectedUnitId = $get('rental_unit_id'))) {
                                    $unitQuery->orWhereKey($selectedUnitId);
                                }
                            });

                            return $query;
                        },
                    )
                    ->getOptionLabelFromRecordUsing(fn (RentalUnit $record): string => $record->full_label)
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (string|int|null $state, Set $set): void {
                        if (! filled($state)) {
                            return;
                        }

                        $rentalUnit = RentalUnit::query()
                            ->where('status', 'vacant')
                            ->find($state);

                        if ($rentalUnit) {
                            $set('monthly_rent', $rentalUnit->monthly_rent);
                            $set('deposit_required', $rentalUnit->deposit_amount);
                        }
                    }),
                Select::make('tenant_id')
                    ->relationship(
                        'tenant',
                        'full_name',
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('start_date')
                    ->default(now())
                    ->required(),
                DatePicker::make('end_date'),
                TextInput::make('monthly_rent')
                    ->required()
                    ->numeric(),
                TextInput::make('deposit_required')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('deposit_paid')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('opening_balance')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                Select::make('status')
                    ->options([
                        'active' => 'Active',
                        'ended' => 'Ended',
                    ])
                    ->required()
                    ->default('active'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
