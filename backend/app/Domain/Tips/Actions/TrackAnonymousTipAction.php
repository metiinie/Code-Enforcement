<?php

namespace App\Domain\Tips\Actions;

use App\Models\Tip;

class TrackAnonymousTipAction
{
    public function execute(string $token): ?Tip
    {
        $tip = Tip::where('access_token', $token)
            ->orWhere('tip_number', $token)
            ->first();

        if (! $tip) {
            return null;
        }

        $tip->update(['last_accessed' => now()]);

        return $tip;
    }
}
