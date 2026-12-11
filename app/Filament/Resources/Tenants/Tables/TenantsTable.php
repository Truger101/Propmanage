<?php

namespace App\Filament\Resources\Tenants\Tables;

use App\Enums\UserRole;
use App\Models\Tenant;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Phone Number')
                    ->visible(fn (): bool => auth()->user()?->role !== UserRole::Stakeholder)
                    ->searchable(),
                TextColumn::make('national_id_or_ref')
                    ->label('National ID Number')
                    ->visible(fn (): bool => auth()->user()?->role !== UserRole::Stakeholder)
                    ->searchable(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->authorize('update', Tenant::class)
                    ->visible(fn (): bool => auth()->user()?->can('update', Tenant::class) ?? false),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorize('deleteAny', Tenant::class)
                        ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
                    ForceDeleteBulkAction::make()
                        ->authorize('forceDeleteAny', Tenant::class)
                        ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
                    RestoreBulkAction::make()
                        ->authorize('restoreAny', Tenant::class)
                        ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
                ]),
            ]);
    }
}
