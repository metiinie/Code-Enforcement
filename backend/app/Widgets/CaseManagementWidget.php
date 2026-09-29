<?php

namespace App\Widgets;

use App\Models\Tip;
use Filament\Widgets\Widget;

class CaseManagementWidget extends Widget
{
    protected string $view = 'filament.widgets.case-management';
    protected static bool $isLazy = false;
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->check();
    }

    protected function getCounts(): array
    {
        $user = auth()->user();
        $cacheKey = \App\Services\Cache\WidgetCacheManager::key(
            'widget_case_management_summary',
            'complaints',
            $user?->id,
            $user ? $user->getRoleNames()->toArray() : []
        );

        return cache()->remember($cacheKey, 60, function () use ($user) {
            $complaintsQuery = \App\Models\Complaint::query();
            $tipsQuery = Tip::where('tip_source', Tip::SOURCE_CALL_CENTER);

            if ($user) {
                if ($user->hasRole('super_admin')) {
                    // All complaints
                } elseif ($user->hasRole('admin')) {
                    $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                    if ($subCityId) {
                        $complaintsQuery->where(function ($q) use ($subCityId) {
                            $q->where('sub_city_id', $subCityId)
                              ->orWhereNull('sub_city_id');
                        });
                    }
                } elseif ($user->hasRole('supervisor')) {
                    $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                    if ($subCityId) {
                        $complaintsQuery->where(function ($q) use ($subCityId, $user) {
                            $q->where('sub_city_id', $subCityId)
                              ->orWhereHas('assignedTo', fn ($uq) => $uq->where('sub_city_id', $subCityId))
                              ->orWhere('assigned_to', $user->id)
                              ->orWhere(fn ($uq) => $uq->whereNull('sub_city_id')->where('status', 'pending'));
                        });

                        $subCityName = \App\Models\SubCity::find($subCityId)?->name_en;
                        if ($subCityName) {
                            $tipsQuery->where('sub_city', $subCityName);
                        }
                    }
                } elseif ($user->hasRole('woreda_coordinator')) {
                    $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
                    $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                    $complaintsQuery->where(function ($q) use ($woredaId, $subCityId) {
                        if ($woredaId) {
                            $q->where('woreda_id', $woredaId);
                        }
                        if ($subCityId) {
                            $q->orWhere(fn ($sq) => $sq->where('sub_city_id', $subCityId)->whereNull('woreda_id'));
                        }
                        $q->orWhereNull('sub_city_id');
                    });
                } elseif ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
                    $complaintsQuery->where('assigned_to', $user->id);
                }
            }

            return [
                'pending' => (clone $complaintsQuery)->where('status', 'pending')->count(),
                'urgent' => (clone $complaintsQuery)->where(function ($q) {
                        $q->whereIn('priority', ['high', 'urgent', 'critical']);
                    })
                    ->whereIn('status', ['pending', 'assigned', 'under_review'])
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
