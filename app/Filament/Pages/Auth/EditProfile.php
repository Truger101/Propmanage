<?php

namespace App\Filament\Pages\Auth;

use App\Enums\UserRole;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class EditProfile extends BaseEditProfile
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        return filament()->auth()->check();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('role_theme')
                    ->label('Your role')
                    ->content(function (): HtmlString {
                        $role = filament()->auth()->user()?->role;

                        if (! $role instanceof UserRole) {
                            return new HtmlString('');
                        }

                        $theme = $role->theme();
                        $icon = $role->icon();

                        return new HtmlString(
                            '<div style="display:inline-flex;width:auto;min-width:max-content;white-space:nowrap;'
                            .'align-items:center;gap:.6rem;padding:6px 12px;'
                            .'border:2px solid '.$theme['border'].';border-radius:.75rem;background:'
                            .$theme['background'].';color:'.$theme['foreground'].'">'
                            .'<x-filament::icon icon="'.$icon.'" style="width:1.25rem;height:1.25rem" />'
                            .e($role->label()).'</div>',
                        );
                    }),
                TextInput::make('business_name')
                    ->visible(fn (): bool => filament()->auth()->user()?->canManageProperties() ?? false)
                    ->maxLength(255),
                TextInput::make('currency')
                    ->label('Currency code')
                    ->visible(fn (): bool => filament()->auth()->user()?->canManageProperties() ?? false)
                    ->required()
                    ->minLength(3)
                    ->maxLength(3)
                    ->rule('regex:/^[A-Za-z]{3}$/')
                    ->dehydrateStateUsing(fn (string $state): string => strtoupper($state)),
                TextInput::make('rent_due_day')
                    ->label('Rent due day')
                    ->visible(fn (): bool => filament()->auth()->user()?->canManageProperties() ?? false)
                    ->numeric()
                    ->rule('integer')
                    ->minValue(1)
                    ->maxValue(31)
                    ->required(),
                $this->getNameFormComponent()
                    ->visible(fn (): bool => filament()->auth()->user()?->role !== UserRole::SystemOwner),
            ]);
    }
}
