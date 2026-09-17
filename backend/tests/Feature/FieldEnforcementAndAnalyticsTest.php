<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ConfiscatedAsset;
use App\Models\PenaltySchedule;
use App\Models\SubCity;
use App\Models\User;
use App\Models\ViolationRecord;
use App\Models\ViolationType;
use App\Models\Violator;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FieldEnforcementAndAnalyticsTest extends TestCase
{
    use DatabaseTransactions;

    private User $officer;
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

        $this->officer = User::factory()->create([
            'sub_city_id' => $this->subCity->id,
            'woreda_id'   => $this->woreda->id,
        ]);
    }

    public function test_officer_can_fetch_assigned_complaints(): void
    {
        Sanctum::actingAs($this->officer);

        $complaint = Complaint::create([
            'complaint_type'    => 'illegal_construction',
            'description'       => 'Unauthorized building expansion on public right-of-way',
            'incident_location' => 'Bole Medhanealem area',
            'priority'          => 'high',
            'status'            => 'assigned',
            'assigned_to'       => $this->officer->id,
            'assigned_at'       => now(),
            'full_name'         => 'Abebe Kebede',
            'email'             => 'abebe@example.com',
            'phone'             => '0911000001',
            'is_anonymous'      => false,
            'sub_city_id'       => $this->subCity->id,
            'woreda_id'         => $this->woreda->id,
        ]);

        $response = $this->getJson('/api/v1/field/complaints');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $tickets = collect($response->json('data'))->pluck('ticket_number');
        $this->assertTrue($tickets->contains($complaint->ticket_number));
    }

    public function test_officer_can_record_enforcement_action_with_warning(): void
    {
        Sanctum::actingAs($this->officer);

        $complaint = Complaint::create([
            'complaint_type'    => 'illegal_waste_disposal',
            'description'       => 'Commercial business disposing effluent into residential drainage',
            'incident_location' => 'Piazza near Churchill Ave',
            'priority'          => 'medium',
            'status'            => 'assigned',
            'assigned_to'       => $this->officer->id,
            'assigned_at'       => now(),
            'full_name'         => 'Aster Bedane',
            'email'             => 'aster@example.com',
            'phone'             => '0911000002',
            'is_anonymous'      => false,
            'sub_city_id'       => $this->subCity->id,
            'woreda_id'         => $this->woreda->id,
        ]);

        $response = $this->postJson("/api/v1/field/complaints/{$complaint->id}/action", [
            'action_type'         => 'warning',
            'investigation_notes' => 'Conducted on-site inspection. Issued formal first notice to stop drainage.',
            'resolution_status'   => 'resolved',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'resolved');

        $this->assertDatabaseHas('complaints', [
            'id'          => $complaint->id,
            'status'      => 'resolved',
            'resolved_by' => $this->officer->id,
        ]);
    }

    public function test_officer_can_record_asset_confiscation(): void
    {
        Sanctum::actingAs($this->officer);

        $receiptNumber = 'REC-TEST-' . random_int(100000, 999999);

        $response = $this->postJson('/api/v1/field/confiscations', [
            'description'            => 'Contraband non-biodegradable thin plastic bags',
            'quantity'               => 50,
            'unit'                   => 'bundles',
            'is_perishable'          => false,
            'seizure_receipt_number' => $receiptNumber,
            'estimated_value'        => 7500.50,
            'notes'                  => 'Confiscated during routine market patrol at Merkato block 3',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.seizure_receipt_number', $receiptNumber)
            ->assertJsonPath('data.estimated_value', 7500.5);

        $this->assertDatabaseHas('confiscated_assets', [
            'seizure_receipt_number' => $receiptNumber,
            'seized_by'              => $this->officer->id,
            'status'                 => 'seized',
        ]);
    }

    public function test_analytics_heatmap_returns_subcity_coordinates(): void
    {
        $response = $this->getJson('/api/v1/analytics/heatmap');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.city', 'Addis Ababa');

        $clusters = $response->json('data.clusters');
        $this->assertIsArray($clusters);
        $this->assertGreaterThanOrEqual(11, count($clusters));

        $first = $clusters[0];
        $this->assertArrayHasKey('name_am', $first);
        $this->assertArrayHasKey('name_en', $first);
        $this->assertArrayHasKey('latitude', $first);
        $this->assertArrayHasKey('longitude', $first);
        $this->assertArrayHasKey('intensity', $first);
    }

    public function test_analytics_correlation_computes_awareness_vs_violations(): void
    {
        $response = $this->getJson('/api/v1/analytics/correlation');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'summary' => [
                        'total_awareness_sessions',
                        'total_citizens_educated',
                        'total_enforcement_actions',
                        'overall_compliance_rate',
                    ],
                    'sub_cities',
                    'analyzed_at',
                ],
            ]);
    }

    public function test_analytics_summary_returns_executive_kpis(): void
    {
        $response = $this->getJson('/api/v1/analytics/summary');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.currency', 'ETB');

        $this->assertArrayHasKey('resolution_rate_pct', $response->json('data'));
        $this->assertArrayHasKey('community_awareness_events', $response->json('data'));
        $this->assertArrayHasKey('citizens_reached', $response->json('data'));
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $response = $this->getJson('/api/v1/field/complaints');
        $response->assertStatus(401);

        $actionRes = $this->postJson('/api/v1/field/complaints/1/action', [
            'action_type'         => 'warning',
            'investigation_notes' => 'Test',
        ]);
        $actionRes->assertStatus(401);

        $confiscateRes = $this->postJson('/api/v1/field/confiscations', [
            'description' => 'Test item',
        ]);
        $confiscateRes->assertStatus(401);
    }
}
