<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone_number')
                    ->label('Phone Number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => $state->label())
                    ->color(fn (UserRole $state): string => $state->badgeColor())
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->visible(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false),
                DeleteAction::make()
                    ->authorize(fn (User $record): bool => auth()->user()?->can('delete', $record) ?? false)
                    ->visible(fn (User $record): bool => auth()->user()?->can('delete', $record) ?? false),
            ]);
    }
}
