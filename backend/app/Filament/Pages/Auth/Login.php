<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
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
        $login = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $remember = $data['remember'] ?? false;

        // Step 1: Find user with a cheap SELECT (no bcrypt) using all candidate logins
        $user = $this->findUserByLogin($login);

        if (! $user || ! Hash::check($password, $user->password)) {
            // Single bcrypt check (~554ms) instead of up to 5× (~2,770ms)
            $this->throwFailureValidationException();
        }

        // Step 2: Log the user in directly (skips redundant Auth::attempt bcrypt)
        Filament::auth()->login($user, $remember);

        session()->regenerate();

        // Force a full browser redirect — bypasses Livewire SPA navigation
        // which queues on the single-threaded dev server and causes delay.
        $this->redirect(Filament::getUrl(), navigate: false);

        return null;
    }

    /**
     * Find a user by login string using cheap SELECT queries only.
     * Checks email, username, and common typo mutations (dot/underscore).
     * No bcrypt hashing occurs here — this is purely a database lookup.
     */
    protected function findUserByLogin(string $login): ?User
    {
        // Primary: exact match on email or username
        $user = User::where('email', $login)->orWhere('username', $login)->first();

        if ($user) {
            return $user;
        }

        // Fallback: common typo mutations (underscore ↔ dot)
        $candidates = array_unique(array_filter([
            str_replace('_', '.', $login),
            str_replace('.', '_', $login),
            str_replace('_', '', $login),
        ], fn ($alt) => $alt !== $login));

        if (empty($candidates)) {
            return null;
        }

        return User::where(function ($query) use ($candidates) {
            foreach ($candidates as $alt) {
                $query->orWhere('email', $alt)->orWhere('username', $alt);
            }
        })->first();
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
