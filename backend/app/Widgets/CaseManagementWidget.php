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
        return cache()->remember('widget_case_management_summary', 60, function () {
            return [
                'pending' => \App\Models\Complaint::where('status', 'pending')->count(),
                'urgent' => \App\Models\Complaint::where('priority', 'high')
                    ->whereIn('status', ['pending', 'assigned'])
                    ->count(),
                'supervisor_queue' => Tip::where('tip_source', Tip::SOURCE_CALL_CENTER)
                    ->where('status', Tip::STATUS_PENDING_SUPERVISOR_REVIEW)
                    ->count(),
                'director_queue' => Tip::where('tip_source', Tip::SOURCE_CALL_CENTER)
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
