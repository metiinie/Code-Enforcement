<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Facades\Filament;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;

class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $login = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        $remember = $data['remember'] ?? false;

        $credentials = $this->getCredentialsFromFormData($data);

        $guard = Filament::auth();

        $attempted = $guard->attempt($credentials, $remember);

        // Fallback only if primary inferred field failed (e.g. username containing @ or vice-versa)
        if (! $attempted) {
            $fallbackField = isset($credentials['email']) ? 'username' : 'email';
            $attempted = $guard->attempt(
                [$fallbackField => $login, 'password' => $password],
                $remember
            );
        }

        // Additional fallback for demo accounts if user entered underscore instead of dot or vice versa
        if (! $attempted) {
            $candidates = [
                str_replace('_', '.', $login),
                str_replace('.', '_', $login),
                str_replace('_', '', $login),
            ];

            foreach ($candidates as $altLogin) {
                if ($altLogin !== $login) {
                    $altField = filter_var($altLogin, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
                    if ($guard->attempt([$altField => $altLogin, 'password' => $password], $remember)) {
                        $attempted = true;
                        break;
                    }
                }
            }
        }

        if (! $attempted) {
            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        $login = $data['email'] ?? '';

        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return [
                'email' => $login,
                'password' => $data['password'] ?? '',
            ];
        }

        return [
            'username' => $login,
            'password' => $data['password'] ?? '',
        ];
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email or Username')
            ->required()
            ->autocomplete()
            ->autofocus();
    }
}
