<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone_number')
                    ->label('Phone Number')
                    ->tel()
                    ->required()
                    ->maxLength(13)
                    ->rule('regex:/^\+254[0-9]{9}$/')
                    ->unique(ignoreRecord: true),
                TextInput::make('pin')
                    ->label('PIN')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->inputMode('numeric')
                    ->placeholder(fn (string $operation): string => $operation === 'edit'
                        ? 'Leave blank to keep current PIN'
                        : '4-digit PIN')
                    ->minLength(4)
                    ->maxLength(4)
                    ->rule('regex:/^[0-9]{4}$/')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->afterStateHydrated(function (TextInput $component, string $operation): void {
                        if ($operation === 'edit') {
                            $component->state(null);
                        }
                    }),
                Select::make('role')
                    ->options(collect(UserRole::cases())
                        ->reject(fn (UserRole $role): bool => $role === UserRole::SystemOwner
                            && ! auth()->user()?->isSystemOwner())
                        ->mapWithKeys(fn (UserRole $role): array => [
                            $role->value => '<span style="display:inline-flex;align-items:center;gap:.5rem">'
                                .'<span style="width:.55rem;height:.55rem;border-radius:9999px;background:'
                                .$role->theme()['dot'].'"></span>'
                                .e($role->label())
                                .'</span>',
                        ])
                        ->all())
                    ->allowHtml()
                    ->required(),
            ]);
    }
}
