<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;

class LoginResponse implements LoginResponseContract
{
    /**
     * Force a hard browser redirect after login to bypass Livewire SPA delay.
     */
    public function toResponse($request)
    {
        $url = Filament::getUrl();

        // Return a full browser redirect, not a Livewire SPA navigate
        return redirect()->to($url);
    }
}
