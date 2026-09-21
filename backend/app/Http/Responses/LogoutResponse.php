<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Facades\Filament;

class LogoutResponse implements LogoutResponseContract
{
    /**
     * Force a hard browser redirect after logout to bypass Livewire SPA delay.
     */
    public function toResponse($request)
    {
        return redirect()->to(Filament::getLoginUrl());
    }
}
