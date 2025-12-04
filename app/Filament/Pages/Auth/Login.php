<?php

namespace App\Filament\Pages\Auth;

use DiogoGPinto\AuthUIEnhancer\Pages\Auth\Concerns\HasCustomLayout;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;

class Login extends BaseLogin
{
    use HasCustomLayout;
    protected function getFormSchema(): array
    {
        return [
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->autocomplete('username'),

            TextInput::make('password')
                ->label('Password')
                ->password()
                ->required()
                ->autocomplete('current-password'),
        ];
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'email'     => $data['email'],
            'password'  => $data['password'],
        ];
    }
}
