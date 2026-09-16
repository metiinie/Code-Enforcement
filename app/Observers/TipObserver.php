<?php

namespace App\Observers;

use App\Domain\Tips\Events\TipStatusUpdated;
use App\Models\Tip;
use App\Services\Cache\WidgetCacheManager;

class TipObserver
{
    public function created(Tip $tip): void
    {
        WidgetCacheManager::invalidate('officer_actions');
    }

    public function updated(Tip $tip): void
    {
        WidgetCacheManager::invalidate('officer_actions');

        if ($tip->wasChanged('status')) {
            $old = $tip->getOriginal('status');
            $new = $tip->status;

            event(new TipStatusUpdated(
                $tip,
                $old,
                $new,
                auth()->id()
            ));
        }
    }

    public function deleted(Tip $tip): void
    {
        WidgetCacheManager::invalidate('officer_actions');
    }
}
