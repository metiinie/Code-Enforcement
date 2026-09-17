<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\SubCity;
use App\Models\VolunteerTip;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductionCutoverSanityTest extends TestCase
{
    use DatabaseTransactions;

    private SubCity $subCity;
    private Woreda $woreda;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subCity = SubCity::first() ?? SubCity::create([
            'code'    => 1,
            'name_en' => 'Addis Ketema',
            'name_am' => 'አዲስ ከተማ',
        ]);

        $this->woreda = Woreda::where('sub_city_id', $this->subCity->id)->first() ?? Woreda::create([
            'sub_city_id' => $this->subCity->id,
            'code'        => 1,
            'name_en'     => 'Woreda 01',
            'name_am'     => 'ወረዳ 01',
        ]);
    }

    public function test_system_health_and_observability_endpoints_are_operational(): void
    {
        $healthRes = $this->getJson('/api/v1/health');
        $healthRes->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'timestamp',
                'environment',
                'checks' => [
                    'database',
                    'cache',
                ],
            ]);

        $this->assertContains($healthRes->json('status'), ['healthy', 'degraded']);

        $metricsRes = $this->getJson('/api/v1/metrics');
        $metricsRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'timestamp',
                    'complaints',
                    'tips',
                ],
            ]);
    }

    public function test_public_citizen_api_endpoints_are_active_and_responsive(): void
    {
        // 1. Complaint Submission
        $complaintRes = $this->postJson('/api/v1/portal/complaints', [
            'full_name'         => 'Kassahun Bekele',
            'phone'             => '+251911554433',
            'email'             => 'kassahun@example.com',
            'complaint_type'    => 'illegal_trade',
            'incident_date'     => now()->toDateString(),
            'incident_location' => 'Bole Subcity near Medhanealem',
            'subject'           => 'Unauthorized Commercial Road Encroachment',
            'description'       => 'Unauthorized structural expansion blocking municipal drainage ditch.',
            'priority'          => 'high',
            'sub_city_id'       => $this->subCity->id,
            'woreda_id'         => $this->woreda->id,
            'is_anonymous'      => false,
        ]);

        $complaintRes->assertStatus(201)
            ->assertJsonPath('success', true);

        $ticket = $complaintRes->json('data.ticket_number');
        $this->assertNotEmpty($ticket);

        // 2. Complaint Tracking
        $trackRes = $this->getJson("/api/v1/portal/complaints/{$ticket}");
        $trackRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ticket_number', $ticket);

        // 3. Anonymous Tip Submission
        $tipRes = $this->postJson('/api/v1/portal/tips', [
            'tip_type'      => 'land_grabbing',
            'location'      => 'Merkato Military Terra',
            'description'   => 'Hazardous unregulated chemical storage in residential district.',
            'urgency_level' => 'high',
            'is_anonymous'  => true,
        ]);

        $tipRes->assertStatus(201)
            ->assertJsonPath('success', true);

        $this->assertNotEmpty($tipRes->json('data.tracking_token'));
    }

    public function test_municipal_gis_and_transparency_analytics_are_accessible(): void
    {
        // Heatmap
        $heatmapRes = $this->getJson('/api/v1/analytics/heatmap');
        $heatmapRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.city', 'Addis Ababa');

        $this->assertNotEmpty($heatmapRes->json('data.clusters'));

        // Correlation
        $correlationRes = $this->getJson('/api/v1/analytics/correlation');
        $correlationRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'summary',
                    'sub_cities',
                ],
            ]);

        // Summary
        $summaryRes = $this->getJson('/api/v1/analytics/summary');
        $summaryRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.currency', 'ETB');
    }

    public function test_filament_admin_panel_is_accessible_and_guarded(): void
    {
        // Admin login page loads
        $loginRes = $this->get('/admin/login');
        $loginRes->assertStatus(200);

        // Protected admin route redirects unauthenticated users
        $adminRes = $this->get('/admin');
        $adminRes->assertStatus(302);
        $this->assertTrue(str_contains($adminRes->headers->get('Location'), '/admin/login'));
    }

    public function test_headless_portal_redirect_mode_when_enabled(): void
    {
        // Enable headless mode dynamically for this test
        config([
            'app.headless_portal'   => true,
            'app.citizen_portal_url' => 'http://localhost:3000',
        ]);

        // Re-bind routes in router to reflect config change
        $this->app['router']->getRoutes()->refreshNameLookups();

        // 1. Root redirect
        $homeRes = $this->get('/');
        $homeRes->assertStatus(302)
            ->assertRedirect('http://localhost:3000');

        // 2. Complaint submit redirect
        $complaintRes = $this->get('/complaint/submit');
        $complaintRes->assertStatus(302)
            ->assertRedirect('http://localhost:3000/complaints/new');

        // 3. Tip submit redirect
        $tipRes = $this->get('/tip/submit');
        $tipRes->assertStatus(302)
            ->assertRedirect('http://localhost:3000/tips/new');

        // 4. Transparency redirect
        $transparencyRes = $this->get('/transparency');
        $transparencyRes->assertStatus(302)
            ->assertRedirect('http://localhost:3000/transparency');
    }
}
