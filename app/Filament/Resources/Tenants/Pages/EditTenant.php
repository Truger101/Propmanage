<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->authorize('delete', Tenant::class)
                ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
            ForceDeleteAction::make()
                ->authorize('forceDelete', Tenant::class)
                ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
            RestoreAction::make()
                ->authorize('restore', Tenant::class)
                ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
        ];
    }
}
