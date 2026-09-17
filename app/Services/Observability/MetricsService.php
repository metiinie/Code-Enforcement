<?php

namespace App\Services\Observability;

use App\Models\AwarenessEngagement;
use App\Models\Complaint;
use App\Models\ConfiscatedAsset;
use App\Models\SmsMessage;
use App\Models\Tip;
use App\Models\User;
use App\Models\VolunteerTip;
use App\Services\Cache\WidgetCacheManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MetricsService
{
    /**
     * Compile operational and domain metrics across all ICAMS subsystems.
     *
     * @return array<string, mixed>
     */
    public function gather(): array
    {
        return [
            'timestamp'   => now()->toIso8601String(),
            'complaints'  => $this->complaintMetrics(),
            'tips'        => $this->tipMetrics(),
            'engagements' => $this->engagementMetrics(),
            'enforcement' => $this->enforcementMetrics(),
            'sms'         => $this->smsMetrics(),
            'cache_tokens' => [
                'engagements'     => WidgetCacheManager::version('engagements'),
                'complaints'      => WidgetCacheManager::version('complaints'),
                'officer_actions' => WidgetCacheManager::version('officer_actions'),
            ],
            'performance' => [
                'memory_usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'memory_peak_mb'  => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            ],
        ];
    }

    protected function complaintMetrics(): array
    {
        if (! Schema::hasTable('complaints')) {
            return ['total' => 0];
        }

        $byStatus = Complaint::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $byPriority = Complaint::select('priority', DB::raw('count(*) as count'))
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();

        return [
            'total'       => array_sum($byStatus),
            'by_status'   => $byStatus,
            'by_priority' => $byPriority,
        ];
    }

    protected function tipMetrics(): array
    {
        $metrics = ['total' => 0];

        if (Schema::hasTable('tips')) {
            $byStatus = Tip::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray();

            $byUrgency = Tip::select('urgency_level', DB::raw('count(*) as count'))
                ->groupBy('urgency_level')
                ->pluck('count', 'urgency_level')
                ->toArray();

            $metrics = [
                'total'      => array_sum($byStatus),
                'by_status'  => $byStatus,
                'by_urgency' => $byUrgency,
            ];
        }

        if (Schema::hasTable('volunteer_tips')) {
            $metrics['volunteer_tips_total'] = VolunteerTip::count();
        }

        return $metrics;
    }

    protected function engagementMetrics(): array
    {
        if (! Schema::hasTable('awareness_engagements')) {
            return ['total' => 0];
        }

        $byType = AwarenessEngagement::select('engagement_type', DB::raw('count(*) as count'))
            ->groupBy('engagement_type')
            ->pluck('count', 'engagement_type')
            ->toArray();

        $totalHeadcount = (int) AwarenessEngagement::sum('headcount');

        return [
            'total'           => array_sum($byType),
            'total_headcount' => $totalHeadcount,
            'by_type'         => $byType,
        ];
    }

    protected function enforcementMetrics(): array
    {
        $metrics = [];

        if (Schema::hasTable('confiscated_assets')) {
            $metrics['confiscated_assets_count'] = ConfiscatedAsset::count();
            $metrics['total_estimated_value'] = (float) ConfiscatedAsset::sum('estimated_value');
        }

        if (Schema::hasTable('users')) {
            $metrics['total_active_users'] = User::count();
        }

        return $metrics;
    }

    protected function smsMetrics(): array
    {
        if (! Schema::hasTable('sms_messages')) {
            return ['total' => 0];
        }

        $byStatus = SmsMessage::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return [
            'total'     => array_sum($byStatus),
            'by_status' => $byStatus,
        ];
    }
}
