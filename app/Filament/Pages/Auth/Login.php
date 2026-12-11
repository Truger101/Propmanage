<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('phone_number')
                    ->label('Phone Number')
                    ->tel()
                    ->required()
                    ->maxLength(13)
                    ->rule('regex:/^\+254[0-9]{9}$/')
                    ->autocomplete('tel')
                    ->autofocus(),
                TextInput::make('pin')
                    ->label('PIN')
                    ->password()
                    ->revealable()
                    ->autocomplete('current-password')
                    ->inputMode('numeric')
                    ->required()
                    ->minLength(4)
                    ->maxLength(4)
                    ->rule('regex:/^[0-9]{4}$/'),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[\SensitiveParameter] array $data): array
    {
        $user = User::query()->where('phone_number', $data['phone_number'])->first();

        if ($user?->pin_locked_until?->isFuture()) {
            throw ValidationException::withMessages([
                'data.pin' => 'This account is locked for 15 minutes after repeated incorrect PIN attempts.',
            ]);
        }

        return [
            'phone_number' => $data['phone_number'],
            'password' => $data['pin'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.phone_number' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}
