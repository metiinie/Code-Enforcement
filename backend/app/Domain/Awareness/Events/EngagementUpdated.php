<?php

namespace App\Domain\Awareness\Events;

use App\Models\AwarenessEngagement;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EngagementUpdated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public AwarenessEngagement $engagement,
        public string $action = 'updated',
        public ?int $updatedByUserId = null
    ) {}
}
