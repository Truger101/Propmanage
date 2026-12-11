<?php

namespace App\Filament\Resources\RentPayments\Schemas;

use App\Models\Lease;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class RentPaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('lease_id')
                    ->label('Active Lease')
                    ->relationship(
                        'lease',
                        'id',
                        modifyQueryUsing: function (Builder $query, Get $get, string $operation): Builder {
                            $query->where(function (Builder $leaseQuery) use ($get, $operation): void {
                                $leaseQuery->where('status', 'active');

                                if ($operation === 'edit' && filled($selectedLeaseId = $get('lease_id'))) {
                                    $leaseQuery->orWhereKey($selectedLeaseId);
                                }
                            });

                            return $query;
                        },
                    )
                    ->getOptionLabelFromRecordUsing(fn (Lease $record): string => $record->display_title)
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (string|int|null $state, Set $set): void {
                        $lease = Lease::query()
                            ->where('status', 'active')
                            ->find($state);

                        $set('amount_paid', $lease?->balanceForPeriod(now()->format('Y-m')) ?? 0);
                    }),
                TextInput::make('amount_paid')
                    ->required()
                    ->numeric()
                    ->minValue(1),
                DatePicker::make('paid_at')
                    ->default(now())
                    ->required(),
                TextInput::make('billing_period')
                    ->default(now()->format('Y-m'))
                    ->regex('/^\d{4}-(0[1-9]|1[0-2])$/')
                    ->required(),
                Select::make('payment_method')
                    ->options([
                        'mobile_money' => 'Mobile Money',
                        'bank_transfer' => 'Bank Transfer',
                        'cash' => 'Cash',
                        'other' => 'Other',
                    ])
                    ->required()
                    ->default('mobile_money'),
                TextInput::make('reference_code')
                    ->maxLength(80),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
