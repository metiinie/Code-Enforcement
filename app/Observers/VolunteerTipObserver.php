<?php

namespace App\Observers;

use App\Models\VolunteerTip;
use App\Services\Cache\WidgetCacheManager;

class VolunteerTipObserver
{
    public function created(VolunteerTip $tip): void
    {
        WidgetCacheManager::invalidate('officer_actions');
    }

    public function updated(VolunteerTip $tip): void
    {
        WidgetCacheManager::invalidate('officer_actions');
    }

    public function deleted(VolunteerTip $tip): void
    {
        WidgetCacheManager::invalidate('officer_actions');
    }
}
