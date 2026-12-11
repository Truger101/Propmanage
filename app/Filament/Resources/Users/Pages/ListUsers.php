<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->authorize('create', User::class)
                ->visible(fn (): bool => auth()->user()?->can('create', User::class) ?? false),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Users: '.User::query()->count().' / '.UserRole::maximumUsers();
    }
}
