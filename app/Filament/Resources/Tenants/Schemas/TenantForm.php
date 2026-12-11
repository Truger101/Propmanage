<?php

namespace App\Filament\Resources\Tenants\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('full_name')
                    ->label('Name')
                    ->required(),
                TextInput::make('phone')
                    ->label('Phone Number')
                    ->tel()
                    ->visible(fn (): bool => auth()->user()?->role !== UserRole::Stakeholder)
                    ->required(),
                TextInput::make('national_id_or_ref')
                    ->label('National ID Number')
                    ->visible(fn (): bool => auth()->user()?->role !== UserRole::Stakeholder)
                    ->required()
                    ->maxLength(255),
            ]);
    }
}
