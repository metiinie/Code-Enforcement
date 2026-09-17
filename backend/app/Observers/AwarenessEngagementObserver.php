<?php

namespace App\Observers;

use App\Domain\Awareness\Events\EngagementUpdated;
use App\Models\AwarenessEngagement;
use App\Services\Cache\WidgetCacheManager;

class AwarenessEngagementObserver
{
    public function created(AwarenessEngagement $engagement): void
    {
        WidgetCacheManager::invalidate('engagements');
        event(new EngagementUpdated($engagement, 'created', auth()->id()));
    }

    public function updated(AwarenessEngagement $engagement): void
    {
        WidgetCacheManager::invalidate('engagements');
        event(new EngagementUpdated($engagement, 'updated', auth()->id()));
    }

    public function deleted(AwarenessEngagement $engagement): void
    {
        WidgetCacheManager::invalidate('engagements');
    }
}
