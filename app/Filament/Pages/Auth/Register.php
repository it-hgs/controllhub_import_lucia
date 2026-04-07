<?php

namespace App\Filament\Pages\Auth;

use App\Models\HREmployee;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\TextInput;
use Filament\Actions\Action;
// use Filament\Forms\Components\Component;
use Filament\Schemas\Components\Component;
use Filament\Forms\Form;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\Registered;

class Register extends BaseRegister
{
    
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
            ->unique($this->getUserModel())
            ->validationMessages([
                'required' => 'Email wajib diisi.',
                'email' => 'Format email tidak valid. Gunakan format: nama@perusahaan.com',
                'unique' => 'Email ini sudah terdaftar di sistem. Silakan gunakan email lain atau hubungi admin jika Anda lupa password.',
            ])
            ->helperText('Gunakan email perusahaan yang terdaftar di database karyawan (HR)');
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(__('filament-panels::auth/pages/register.form.password.label'))
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->rule(Password::min(8)
                ->letters()           // Harus ada huruf
                ->mixedCase()         // Harus ada huruf besar DAN kecil
                ->numbers()           // Harus ada angka
                ->symbols()           // Harus ada simbol (!@#$%^&*...)
                ->uncompromised()     // Cek apakah password pernah bocor di data breach
            )
            ->helperText('Password minimal 8 karakter, mengandung huruf besar, huruf kecil, angka, dan simbol (!@#$%^&*)')
            ->validationMessages([
                'required' => 'Password wajib diisi.',
                'min' => 'Password harus minimal 8 karakter.',
                'same' => 'Konfirmasi password tidak cocok.',
            ])
            ->suffixAction(
                Action::make('generatePassword')
                    ->icon('heroicon-o-sparkles')
                    ->tooltip('Generate Password Kuat')
                    ->action(function ($set, $livewire) {
                        $password = $this->generateSecurePassword();
                        $set('password', $password);
                        $set('passwordConfirmation', $password);
                        
                        // Show notification with masked password
                        $masked = str_repeat('•', strlen($password));
                        Notification::make()
                            ->title('🔐 Password berhasil di-generate!')
                            ->body("Password baru: **{$masked}**\n\nKlik 👁️ pada field password untuk melihat dan menyalin.")
                            ->success()
                            ->persistent()
                            ->send();
                    })
            )
            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
            ->same('passwordConfirmation')
            ->validationAttribute(__('filament-panels::pages/auth/register.form.password.validation_attribute'));
    }
    
    /**
     * Generate a secure random password that meets all requirements
     */
    protected function generateSecurePassword(int $length = 16): string
    {
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $symbols = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        // Ensure at least one of each required character type
        $password = [
            $lowercase[random_int(0, strlen($lowercase) - 1)],
            $lowercase[random_int(0, strlen($lowercase) - 1)],
            $uppercase[random_int(0, strlen($uppercase) - 1)],
            $uppercase[random_int(0, strlen($uppercase) - 1)],
            $numbers[random_int(0, strlen($numbers) - 1)],
            $numbers[random_int(0, strlen($numbers) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];
        
        // Fill remaining length with random characters from all types
        $allChars = $lowercase . $uppercase . $numbers . $symbols;
        $remaining = $length - count($password);
        
        for ($i = 0; $i < $remaining; $i++) {
            $password[] = $allChars[random_int(0, strlen($allChars) - 1)];
        }
        
        // Shuffle to randomize position
        shuffle($password);
        
        return implode('', $password);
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

        // Skip HR validation for local development
        if (app()->environment('local')) {
            // Use email prefix as name for local testing
            $data['name'] = ucfirst(explode('@', $email)[0]);
            return $data;
        }

        // Check against External MySQL DB
        $employee = HREmployee::where('Email', $email)->first();

        if (! $employee) {
            Notification::make()
                ->title('Email tidak valid')
                ->body('Email yang Anda masukkan tidak terdaftar di database karyawan. Pastikan menggunakan email perusahaan yang benar.')
                ->danger()
                ->send();

            // Generic error message untuk keamanan (tidak mengungkap detail)
            throw ValidationException::withMessages([
                'data.email' => 'Email tidak dapat diverifikasi. Hubungi admin HR jika Anda merasa ini adalah kesalahan.',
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
