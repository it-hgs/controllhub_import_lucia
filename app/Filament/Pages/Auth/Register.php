<?php

namespace App\Filament\Pages\Auth;

use App\Models\HREmployee;
use DiogoGPinto\AuthUIEnhancer\Pages\Auth\Concerns\HasCustomLayout;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\TextInput;
// use Filament\Forms\Components\Component;
use Filament\Schemas\Components\Component;
use Filament\Forms\Form;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\Registered;

class Register extends BaseRegister
{
    use HasCustomLayout;
    
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                // $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(__('filament-panels::auth/pages/register.form.email.label'))
            ->email()
            ->required()
            ->maxLength(255)
            ->unique($this->getUserModel());
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(__('filament-panels::auth/pages/register.form.password.label'))
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->rule(\Illuminate\Validation\Rules\Password::min(6))
            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
            ->same('passwordConfirmation')
            ->validationAttribute(__('filament-panels::pages/auth/register.form.password.validation_attribute'));
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label(__('filament-panels::auth/pages/register.form.password_confirmation.label'))
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->dehydrated(false);
    }

    protected function mutateFormDataBeforeRegister(array $data): array
    {
        $email = $data['email'];

        // Check against External MySQL DB
        $employee = HREmployee::where('Email', $email)->first();

        if (! $employee) {
            Notification::make()
                ->title('Email tidak terdaftar di database karyawan.')
                ->danger()
                ->send();

            throw ValidationException::withMessages([
                'data.email' => 'Email tidak ditemukan di database karyawan (HR).',
            ]);
        }

        // Auto-fill Name from Emp_Name
        $data['name'] = $employee->Emp_Name;

        return $data;
    }

    public function handleRegistration(array $data): \Illuminate\Database\Eloquent\Model
    {
        $user = parent::handleRegistration($data);

        // $user->assignRole('Pegawai');

        event(new Registered($user));

        return $user;
    }
}
