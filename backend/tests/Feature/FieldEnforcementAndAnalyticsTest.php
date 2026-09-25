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

        $schedule = PenaltySchedule::first() ?? PenaltySchedule::create([
            'code'           => 'SCHED-TEST',
            'name_am'        => 'የሙከራ ቅጣት መደብ',
            'name_en'        => 'Test Schedule',
            'level'          => 1,
            'effective_from' => now()->subYear()->toDateString(),
            'is_active'      => true,
        ]);

        $violator = Violator::create([
            'id_number'    => 'ID-TEST-' . random_int(1000, 9999),
            'type'         => 'individual',
            'full_name_am' => 'ሙከራ ተከሳሽ',
            'full_name_en' => 'Test Offender',
            'sub_city_id'  => $this->subCity->id,
            'woreda_id'    => $this->woreda->id,
            'phone'        => '0911999888',
        ]);

        $violationType = ViolationType::first() ?? ViolationType::create([
            'penalty_schedule_id' => $schedule->id,
            'code'                => 'VT-PLASTIC',
            'name_am'             => 'የፕላስቲክ ከረጢት ደንብ ጥሰት',
            'name_en'             => 'Plastic Bag Ban Violation',
            'fine_amount'         => 1500,
            'is_active'           => true,
        ]);

        $vr = ViolationRecord::create([
            'violator_id'         => $violator->id,
            'violation_type_id'   => $violationType->id,
            'sub_city_id'         => $this->subCity->id,
            'woreda_id'           => $this->woreda->id,
            'violation_date'      => now()->toDateString(),
            'reported_by'         => $this->officer->id,
            'status'              => 'open',
            'action_taken'        => 'confiscation',
            'investigation_notes' => 'On-site contraband plastic bag inspection at Merkato',
        ]);

        $receiptNumber = 'REC-TEST-' . random_int(100000, 999999);

        $response = $this->postJson('/api/v1/field/confiscations', [
            'violation_record_id'    => $vr->id,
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
            'violation_record_id'    => $vr->id,
            'seized_by'              => $this->officer->id,
            'status'                 => 'seized',
        ]);
    }

    public function test_confiscation_without_violation_or_case_is_rejected_with_422(): void
    {
        Sanctum::actingAs($this->officer);

        $receiptNumber = 'REC-ORPHAN-' . random_int(100000, 999999);

        $response = $this->postJson('/api/v1/field/confiscations', [
            'description'            => 'Orphaned contraband item without violation reference',
            'quantity'               => 10,
            'unit'                   => 'boxes',
            'is_perishable'          => false,
            'seizure_receipt_number' => $receiptNumber,
            'estimated_value'        => 1200.00,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'A seizure receipt cannot be generated without an active, verified Violation Record or Case/Complaint ID.');

        $this->assertDatabaseMissing('confiscated_assets', [
            'seizure_receipt_number' => $receiptNumber,
        ]);
    }

    public function test_analytics_returns_insufficient_data_when_no_tips_exist_instead_of_fake_85(): void
    {
        $response = $this->getJson('/api/v1/analytics/correlation');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'summary' => [
                        'total_awareness_sessions',
                        'total_citizens_educated',
                        'total_enforcement_actions',
                        'overall_compliance_rate',
                        'data_status',
                    ],
                ],
            ]);

        $rate = $response->json('data.summary.overall_compliance_rate');
        $this->assertNotEquals(85.0, $rate, 'Analytics must never return fabricated 85.0% compliance rate.');
    }

    public function test_officer_can_upload_attachment_for_complaints_and_confiscations(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->officer);

        $complaint = Complaint::create([
            'full_name'         => 'Test Complainant',
            'email'             => 'testcomplainant@example.com',
            'phone'             => '0911999777',
            'priority'          => 'medium',
            'complaint_type'    => 'illegal_dumping',
            'description'       => 'Test waste dumping',
            'incident_location' => 'Merkato',
            'status'            => 'assigned',
            'assigned_to'       => $this->officer->id,
            'sub_city_id'       => $this->subCity->id,
            'woreda_id'         => $this->woreda->id,
        ]);

        $file = UploadedFile::fake()->image('evidence.jpg', 640, 480);

        $response = $this->postJson('/api/v1/field/attachments', [
            'file'        => $file,
            'local_uuid'  => (string) \Illuminate\Support\Str::uuid(),
            'entity_type' => 'complaint',
            'entity_uuid' => $complaint->ticket_number,
            'caption'     => 'On-site illegal dumping proof',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $complaint->refresh();
        $this->assertNotEmpty($complaint->attachments);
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

    public function test_confiscation_is_idempotent_when_resubmitted_with_same_receipt_or_local_uuid(): void
    {
        Sanctum::actingAs($this->officer);

        $complaint = Complaint::create([
            'full_name'         => 'Merchant Alpha',
            'email'             => 'merchant@example.com',
            'phone'             => '0911000111',
            'priority'          => 'medium',
            'complaint_type'    => 'illegal_trade',
            'description'       => 'Sidewalk obstruction',
            'incident_location' => 'Bole Medhanealem',
            'status'            => 'assigned',
            'assigned_to'       => $this->officer->id,
            'sub_city_id'       => $this->subCity->id,
            'woreda_id'         => $this->woreda->id,
        ]);

        $localUuid = (string) \Illuminate\Support\Str::uuid();
        $receiptNumber = 'REC-IDEM-001';

        $payload = [
            'local_uuid'             => $localUuid,
            'complaint_id'           => $complaint->id,
            'description'            => '10 Cartons of contraband cigarettes',
            'quantity'               => 10,
            'unit'                   => 'cartons',
            'is_perishable'          => false,
            'seizure_receipt_number' => $receiptNumber,
            'estimated_value'        => 15000,
            'notes'                  => 'First submission',
        ];

        // 1. First submission (creates asset)
        $res1 = $this->postJson('/api/v1/field/confiscations', $payload);
        $res1->assertStatus(201)
            ->assertJsonPath('success', true);
        $assetId = $res1->json('data.id');

        $this->assertEquals(1, ConfiscatedAsset::where('seizure_receipt_number', $receiptNumber)->count());

        // 2. Second submission (simulating mobile network retry with identical local_uuid and receipt)
        $res2 = $this->postJson('/api/v1/field/confiscations', $payload);
        $res2->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('idempotent', true)
            ->assertJsonPath('data.id', $assetId);

        // Ensure database still contains strictly 1 record for this receipt
        $this->assertEquals(1, ConfiscatedAsset::where('seizure_receipt_number', $receiptNumber)->count());
    }

    public function test_batch_sync_supports_offline_confiscations_idempotently(): void
    {
        Sanctum::actingAs($this->officer);

        $complaint = Complaint::create([
            'full_name'         => 'Trader Beta',
            'email'             => 'trader@example.com',
            'phone'             => '0911000222',
            'priority'          => 'high',
            'complaint_type'    => 'illegal_trade',
            'description'       => 'Unauthorized street vending',
            'incident_location' => 'Merkato',
            'status'            => 'assigned',
            'assigned_to'       => $this->officer->id,
            'sub_city_id'       => $this->subCity->id,
            'woreda_id'         => $this->woreda->id,
        ]);

        $localUuid = (string) \Illuminate\Support\Str::uuid();
        $receiptNumber = 'REC-SYNC-002';

        $syncPayload = [
            'records' => [
                [
                    'record_type'            => 'confiscation',
                    'local_uuid'             => $localUuid,
                    'complaint_id'           => $complaint->id,
                    'description'            => '5 Sacks of coffee beans',
                    'quantity'               => 5,
                    'unit'                   => 'sacks',
                    'is_perishable'          => false,
                    'seizure_receipt_number' => $receiptNumber,
                    'estimated_value'        => 25000,
                ],
            ],
        ];

        // First sync pass
        $syncRes1 = $this->postJson('/api/v1/field/sync', $syncPayload);
        $syncRes1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('results.0.status', 'synced');

        $this->assertDatabaseHas('confiscated_assets', [
            'local_uuid'             => $localUuid,
            'seizure_receipt_number' => $receiptNumber,
        ]);

        // Second sync pass (replaying sync queue)
        $syncRes2 = $this->postJson('/api/v1/field/sync', $syncPayload);
        $syncRes2->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('results.0.status', 'synced');

        // Ensure database still contains strictly 1 record for this receipt
        $this->assertEquals(1, ConfiscatedAsset::where('seizure_receipt_number', $receiptNumber)->count());
    }

    public function test_internal_affairs_complaints_are_isolated_from_field_officer_alerts(): void
    {
        Sanctum::actingAs($this->officer);

        // 1. Create a public municipal enforcement complaint (should appear in alerts)
        $publicComplaint = Complaint::create([
            'full_name'         => 'Citizen A',
            'email'             => 'citizen.a@example.com',
            'phone'             => '0911333444',
            'priority'          => 'urgent',
            'complaint_type'    => 'illegal_dumping',
            'description'       => 'Public waste on road',
            'incident_location' => 'Arada street',
            'status'            => 'pending',
            'sub_city_id'       => $this->subCity->id,
            'woreda_id'         => $this->woreda->id,
        ]);

        // 2. Create an internal affairs complaint (should be strictly excluded from field alerts)
        $iaComplaint = Complaint::create([
            'full_name'         => 'Citizen B',
            'email'             => 'citizen.b@example.com',
            'phone'             => '0911555666',
            'priority'          => 'urgent',
            'complaint_type'    => 'corruption',
            'officer_name'      => 'Officer X',
            'officer_badge'     => 'BADGE-999',
            'description'       => 'Bribery accusation against municipal staff',
            'incident_location' => 'Arada sub-city office',
            'status'            => 'pending',
            'sub_city_id'       => $this->subCity->id,
            'woreda_id'         => $this->woreda->id,
        ]);

        $response = $this->getJson('/api/v1/field/alerts');
        $response->assertStatus(200);

        $alertTickets = collect($response->json('data.complaints'))->pluck('ticket_number');

        $this->assertTrue($alertTickets->contains($publicComplaint->ticket_number), 'Public complaint must appear in field alerts.');
        $this->assertFalse($alertTickets->contains($iaComplaint->ticket_number), 'Internal affairs complaint must be isolated from field alerts.');
    }

    public function test_field_officer_cannot_resolve_internal_affairs_misconduct_complaint(): void
    {
        Sanctum::actingAs($this->officer);

        // Create an internal affairs complaint
        $iaComplaint = Complaint::create([
            'full_name'         => 'Citizen C',
            'email'             => 'citizen.c@example.com',
            'phone'             => '0911777888',
            'priority'          => 'high',
            'complaint_type'    => 'misconduct',
            'officer_name'      => 'Field Staff Member',
            'description'       => 'Aggressive misconduct during inspection',
            'incident_location' => 'Kirkos',
            'status'            => 'assigned',
            'assigned_to'       => $this->officer->id,
            'sub_city_id'       => $this->subCity->id,
            'woreda_id'         => $this->woreda->id,
        ]);

        $response = $this->postJson("/api/v1/field/complaints/{$iaComplaint->id}/action", [
            'action_type'         => 'no_violation',
            'investigation_notes' => 'Attempting to dismiss misconduct accusation.',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'Internal affairs and officer misconduct complaints cannot be resolved by field officers. These cases must be investigated by Internal Affairs / Administrative Oversight.');
    }

    public function test_conflict_of_interest_prevents_assigning_complaint_to_accused_officer(): void
    {
        $accusedOfficer = User::create([
            'name'     => 'Commander Dawit',
            'email'    => 'dawit.cmd@example.com',
            'username' => 'dawit.cmd',
            'password' => bcrypt('password'),
        ]);

        $complaint = Complaint::create([
            'full_name'         => 'Complainant Citizen',
            'email'             => 'citizen@example.com',
            'phone'             => '0911222333',
            'priority'          => 'high',
            'complaint_type'    => 'harassment',
            'officer_name'      => 'Commander Dawit',
            'description'       => 'Accusation against Dawit',
            'incident_location' => 'Bole',
            'status'            => 'pending',
        ]);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Conflict of Interest: A complaint cannot be assigned to the officer named in the grievance.');

        $complaint->update([
            'assigned_to' => $accusedOfficer->id,
        ]);
    }
}
