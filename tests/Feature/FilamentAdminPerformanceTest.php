<?php

namespace Tests\Feature;

use App\Filament\Exports\IncidentReportExporter;
use App\Filament\Exports\ViolationRecordExporter;
use App\Filament\Resources\ComplaintResource;
use App\Filament\Resources\OfficerResource;
use App\Filament\Resources\TipResource;
use App\Filament\Resources\ViolationRecordResource;
use App\Filament\Widgets\EngagementByTypeChart;
use App\Filament\Widgets\LatestEngagementsWidget;
use App\Filament\Widgets\OfficerActionSummaryWidget;
use App\Filament\Widgets\ViolationHeatmapWidget;
use App\Models\IncidentReport;
use App\Models\User;
use App\Models\ViolationRecord;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use ReflectionClass;
use Tests\TestCase;

class FilamentAdminPerformanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_resource_queries_eager_load_relationships(): void
    {
        // 1. ComplaintResource
        $complaintLoads = array_keys(ComplaintResource::getEloquentQuery()->getEagerLoads());
        $this->assertContains('assignedTo', $complaintLoads, 'ComplaintResource must eager load assignedTo');
        $this->assertContains('assignedDepartment', $complaintLoads, 'ComplaintResource must eager load assignedDepartment');

        // 2. TipResource (acting as admin)
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $tipLoads = array_keys(TipResource::getEloquentQuery()->getEagerLoads());
        $this->assertContains('createdBy', $tipLoads, 'TipResource must eager load createdBy');
        $this->assertContains('assignedTo', $tipLoads, 'TipResource must eager load assignedTo');
        $this->assertContains('assignedDepartment', $tipLoads, 'TipResource must eager load assignedDepartment');

        // 3. ViolationRecordResource
        $violationLoads = array_keys(ViolationRecordResource::getEloquentQuery()->getEagerLoads());
        $this->assertContains('violator', $violationLoads, 'ViolationRecordResource must eager load violator');
        $this->assertContains('violationType', $violationLoads, 'ViolationRecordResource must eager load violationType');
        $this->assertContains('subCity', $violationLoads, 'ViolationRecordResource must eager load subCity');
        $this->assertContains('woreda', $violationLoads, 'ViolationRecordResource must eager load woreda');
        $this->assertContains('reportedByUser', $violationLoads, 'ViolationRecordResource must eager load reportedByUser');

        // 4. OfficerResource
        $officerLoads = array_keys(OfficerResource::getEloquentQuery()->getEagerLoads());
        $this->assertContains('department', $officerLoads, 'OfficerResource must eager load department');
        $this->assertContains('user', $officerLoads, 'OfficerResource must eager load user');
    }

    public function test_exporters_eager_load_relationships(): void
    {
        // ViolationRecordExporter
        $violationExportQuery = ViolationRecordExporter::modifyQuery(ViolationRecord::query());
        $violationExportLoads = array_keys($violationExportQuery->getEagerLoads());

        $this->assertContains('violator', $violationExportLoads);
        $this->assertContains('violationType', $violationExportLoads);
        $this->assertContains('subCity', $violationExportLoads);
        $this->assertContains('woreda', $violationExportLoads);
        $this->assertContains('reportedByUser', $violationExportLoads);

        // IncidentReportExporter
        $incidentExportQuery = IncidentReportExporter::modifyQuery(IncidentReport::query());
        $incidentExportLoads = array_keys($incidentExportQuery->getEagerLoads());

        $this->assertContains('employee', $incidentExportLoads);
        $this->assertContains('reportedBy', $incidentExportLoads);
    }

    public function test_widgets_are_configured_for_lazy_loading(): void
    {
        $widgets = [
            ViolationHeatmapWidget::class,
            EngagementByTypeChart::class,
            OfficerActionSummaryWidget::class,
            LatestEngagementsWidget::class,
        ];

        foreach ($widgets as $widgetClass) {
            $ref = new ReflectionClass($widgetClass);
            $this->assertTrue($ref->hasProperty('isLazy'), "{$widgetClass} must have an isLazy property");

            $prop = $ref->getProperty('isLazy');
            $prop->setAccessible(true);
            $this->assertTrue((bool) $prop->getValue(), "{$widgetClass}::\$isLazy must be true");
        }
    }

    public function test_unauthenticated_admin_access_redirects_to_login(): void
    {
        $response = $this->get('/admin');

        $response->assertStatus(302);
        $this->assertTrue(str_contains($response->headers->get('Location'), '/admin/login'));
    }
}
