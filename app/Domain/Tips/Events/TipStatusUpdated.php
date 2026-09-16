<?php

namespace App\Domain\Tips\Events;

use App\Models\Tip;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TipStatusUpdated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Tip $tip,
        public ?string $oldStatus,
        public string $newStatus,
        public ?int $updatedByUserId = null
    ) {}
}
