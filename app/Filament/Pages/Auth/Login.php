<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\Component;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    protected string $view = 'filament.pages.auth.login';

    public function getHeading(): string
    {
        return 'Selamat datang kembali';
    }

    public function getSubheading(): ?string
    {
        return 'Masuk ke Sistem Informasi Anak Asuh (SIAA)';
    }

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()
            ->label('Email')
            ->extraInputAttributes([
                'inputmode' => 'email',
                'autocomplete' => 'email',
            ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()
            ->label('Password')
            ->revealable(true)
            ->extraInputAttributes([
                'id' => 'siaa-login-password',
                'autocomplete' => 'current-password',
            ]);
    }

    protected function throwFailureValidationException(): never
    {
        $this->dispatch('login-failed');

        throw ValidationException::withMessages([
            'data.password' => 'Email atau kata sandi belum cocok. Periksa kembali atau hubungi Admin.',
        ]);
    }
}
