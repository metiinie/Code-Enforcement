<?php

namespace App\Widgets;

use App\Models\Tip;
use Filament\Widgets\Widget;

class CaseManagementWidget extends Widget
{
    protected string $view = 'filament.widgets.case-management';
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->check();
    }

    protected function getCounts(): array
    {
        $user = auth()->user();
        $cacheKey = 'widget_case_management_summary_' . ($user ? $user->id : 'guest');

        return cache()->remember($cacheKey, 60, function () use ($user) {
            $complaintsQuery = \App\Models\Complaint::query();
            $tipsQuery = Tip::where('tip_source', Tip::SOURCE_CALL_CENTER);

            if ($user && $user->hasRole('supervisor')) {
                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                
                // Scope complaints to assigned officers in the supervisor's sub-city
                $complaintsQuery->whereHas('assignedTo', function ($q) use ($subCityId) {
                    $q->where('sub_city_id', $subCityId);
                });

                // Scope tips to the supervisor's sub-city string name
                if ($subCityId) {
                    $subCityName = \App\Models\SubCity::find($subCityId)?->name_en;
                    if ($subCityName) {
                        $tipsQuery->where('sub_city', $subCityName);
                    }
                }
            }

            return [
                'pending' => (clone $complaintsQuery)->where('status', 'pending')->count(),
                'urgent' => (clone $complaintsQuery)->where('priority', 'high')
                    ->whereIn('status', ['pending', 'assigned'])
                    ->count(),
                'supervisor_queue' => (clone $tipsQuery)
                    ->where('status', Tip::STATUS_PENDING_SUPERVISOR_REVIEW)
                    ->count(),
                'director_queue' => (clone $tipsQuery)
                    ->where('status', Tip::STATUS_PENDING_DIRECTOR_REVIEW)
                    ->count(),
            ];
        });
    }

    public function getPendingCount(): int
    {
        return $this->getCounts()['pending'] ?? 0;
    }

    public function getUrgentCount(): int
    {
        return $this->getCounts()['urgent'] ?? 0;
    }

    public function getSupervisorQueueCount(): int
    {
        return $this->getCounts()['supervisor_queue'] ?? 0;
    }

    public function getDirectorQueueCount(): int
    {
        return $this->getCounts()['director_queue'] ?? 0;
    }
}
