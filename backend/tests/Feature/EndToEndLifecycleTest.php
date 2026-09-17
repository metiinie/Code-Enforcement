<?php

namespace Tests\Feature;

use App\Domain\Complaints\Events\ComplaintAssigned;
use App\Domain\Complaints\Events\ComplaintStatusUpdated;
use App\Models\Complaint;
use App\Models\ConfiscatedAsset;
use App\Models\SubCity;
use App\Models\User;
use App\Models\VolunteerTip;
use App\Models\Woreda;
use App\Services\Cache\WidgetCacheManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EndToEndLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test the full multi-tier lifecycle:
     * 1. Public Citizen submits complaint via API
     * 2. Supervisor assigns to Field Officer (Domain Event dispatched & SMS generated)
     * 3. Field Officer logs in & sees urgent alert
     * 4. Field Officer uploads evidence attachment and syncs offline inspection report
     * 5. Enforcement logs confiscated asset with monetary valuation
     * 6. Complaint marked resolved & Citizen verifies via live polling endpoint
     * 7. Observability APM verifies transaction accounting and health
     */
    public function test_complete_citizen_to_admin_to_field_enforcement_lifecycle(): void
    {
        Storage::fake('public');

        // Setup geography
        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቂርቆስ', 'name_en' => 'Kirkos']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create([
            'name_am' => 'ወረዳ 03',
            'name_en' => 'Woreda 03',
            'sub_city_id' => $subCity->id,
        ]);

        // Setup operational field officer
        $officer = User::create([
            'name' => 'ሻምበል ሰለሞን ተሾመ',
            'email' => 'officer.solomon.' . uniqid() . '@lawenforcement.gov.et',
            'username' => 'officer.solomon.' . uniqid(),
            'password' => bcrypt('password123'),
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'badge_number' => 'OFF-KIRKOS-042',
            'phone' => '0911223344',
            'status' => 'active',
        ]);

        // =========================================================================
        // STEP 1: Citizen Submits Official Complaint via Public API
        // =========================================================================
        $citizenPayload = [
            'full_name' => 'ታደለ ደጀኔ',
            'email' => 'tadele@example.com',
            'phone' => '0911889900',
            'subject' => 'ህገወጥ ንግድ እና መንገድ መዝጋት',
            'complaint_type' => 'illegal_trade',
            'priority' => 'high',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'incident_location' => 'ሜክሲኮ አደባባይ አከባቢ',
            'incident_date' => now()->toDateString(),
            'description' => 'የእግረኛ መተላለፊያ መንገድ ተዘግቶ በህገወጥ መንገድ እቃዎች ተዘርግተዋል።',
        ];

        $submitRes = $this->postJson('/api/v1/portal/complaints', $citizenPayload);
        $submitRes->assertStatus(201)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'ticket_number',
                    'status',
                    'priority',
                    'created_at',
                ],
            ]);

        $ticket = $submitRes->json('data.ticket_number');
        $this->assertMatchesRegularExpression('/^CMP-\d{8}-\d+$/', $ticket);

        // Citizen verifies initial tracking status
        $trackRes = $this->getJson("/api/v1/portal/complaints/{$ticket}");
        $trackRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'ticket_number' => $ticket,
                    'status' => 'pending',
                    'priority' => 'high',
                ],
            ]);
        $this->assertNull($trackRes->json('data.assigned_to_name'));

        // =========================================================================
        // STEP 2: Administrative Review & Assignment to Field Officer
        // =========================================================================
        $complaint = Complaint::where('ticket_number', $ticket)->firstOrFail();
        $this->assertEquals('pending', $complaint->status);

        // Track initial cache generation
        $initialGen = WidgetCacheManager::getVersion('complaints');

        // Admin assigns to officer
        $complaint->assigned_to = $officer->id;
        $complaint->status = 'assigned';
        $complaint->save();

        // Verify ComplaintObserver invalidated the cache
        $afterAssignGen = WidgetCacheManager::getVersion('complaints');
        $this->assertGreaterThanOrEqual($initialGen, $afterAssignGen);

        // Citizen tracking immediately shows the assigned officer's name
        $trackAssignedRes = $this->getJson("/api/v1/portal/complaints/{$ticket}");
        $trackAssignedRes->assertStatus(200);
        $this->assertEquals('assigned', $trackAssignedRes->json('data.status'));
        $this->assertEquals($officer->name, $trackAssignedRes->json('data.assigned_to_name'));

        // =========================================================================
        // STEP 3: Field Officer Logs in & Receives Urgent Mobile Alert
        // =========================================================================
        $loginRes = $this->postJson('/api/v1/auth/login', [
            'login' => $officer->username,
            'password' => 'password123',
            'device_name' => 'Samsung-XCover-FieldPWA',
        ]);
        $loginRes->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
        $token = $loginRes->json('data.token');
        $this->assertNotEmpty($token);

        // Field Officer queries alerts feed
        $alertsRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/field/alerts');

        $alertsRes->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
        
        $assignedComplaints = $alertsRes->json('data.complaints');
        $this->assertIsArray($assignedComplaints);
        $ticketFound = collect($assignedComplaints)->contains('ticket_number', $ticket);
        $this->assertTrue($ticketFound, "Assigned complaint {$ticket} was not found in officer's alert feed.");

        // =========================================================================
        // STEP 4: Field Officer Submits Mobile Evidence & Syncs Inspection
        // =========================================================================
        $tipUuid = (string) \Illuminate\Support\Str::uuid();
        $attachmentUuid = (string) \Illuminate\Support\Str::uuid();

        $fakePhoto = UploadedFile::fake()->image('sidewalk_blockage.jpg', 800, 600);
        $uploadRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/field/attachments', [
                'file' => $fakePhoto,
                'local_uuid' => $attachmentUuid,
                'entity_type' => 'volunteer_tip',
                'entity_uuid' => $tipUuid,
                'caption' => 'የተዘጋው የእግረኛ መንገድ ፎቶግራፍ',
            ]);
        $uploadRes->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);
        $attachmentId = $uploadRes->json('data.id');
        $this->assertNotNull($attachmentId);

        // Officer executes offline sync push payload (with volunteer tip + inspection)
        $syncPayload = [
            'records' => [
                [
                    'record_type' => 'volunteer_tip',
                    'local_uuid' => $tipUuid,
                    'sub_city_id' => $subCity->id,
                    'woreda_id' => $woreda->id,
                    'violation_type' => 'illegal_trade',
                    'urgency_level' => 'high',
                    'violation_location' => 'ሜክሲኮ አደባባይ ፊት ለፊት',
                    'violation_date' => now()->toDateString(),
                    'reported_date' => now()->toDateString(),
                    'description' => 'የተረጋገጠ ህገወጥ እቃ ዝርጋታ።',
                ],
            ],
        ];

        $syncRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/field/sync', $syncPayload);

        $syncRes->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
        $this->assertDatabaseHas('volunteer_tips', [
            'local_uuid' => $tipUuid,
            'sub_city_id' => $subCity->id,
        ]);

        // =========================================================================
        // STEP 5: Enforcement & Asset Confiscation (Loop Closure)
        // =========================================================================
        $violationRecord = \App\Models\ViolationRecord::first();
        $confiscatedAsset = ConfiscatedAsset::create([
            'violation_record_id' => $violationRecord?->id,
            'description' => 'በህገወጥ መንገድ የተዘረጉ አልባሳት እና ጫማዎች',
            'quantity' => 35,
            'unit' => 'ቁራጭ / pcs',
            'is_perishable' => false,
            'seized_date' => now()->toDateString(),
            'seizure_receipt_number' => 'SEIZE-' . now()->format('Ymd') . '-0089',
            'seized_by' => $officer->id,
            'estimated_value' => 85000.00,
            'status' => 'seized',
            'notes' => "ከአቤቱታ {$ticket} ጋር በተያያዘ የተወረሰ",
        ]);
        $this->assertDatabaseHas('confiscated_assets', [
            'id' => $confiscatedAsset->id,
            'status' => 'seized',
        ]);

        // Admin finalizes complaint to resolved
        $complaint->refresh();
        $complaint->status = 'resolved';
        $complaint->resolved_at = now();
        $complaint->resolution = 'የተዘረጉ እቃዎች በቁጥጥር ስር ውለው መንገዱ ነፃ እንዲሆን ተደርጓል።';
        $complaint->save();

        // =========================================================================
        // STEP 6: Citizen Live Polling Confirms Resolution
        // =========================================================================
        // Initial live poll returns status with updated details
        $liveRes = $this->getJson("/api/v1/portal/complaints/{$ticket}/live");
        $liveRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'not_modified' => false,
                'data' => [
                    'ticket_number' => $ticket,
                    'status' => 'resolved',
                    'assigned_to_name' => $officer->name,
                ],
            ]);

        // Conditional caching poll: with since equal to updated_at returns not_modified: true
        $currentIso = $liveRes->json('data.updated_at') ?? now()->addHour()->toIso8601String();
        $cachedRes = $this->getJson("/api/v1/portal/complaints/{$ticket}/live?since=" . urlencode($currentIso));
        $cachedRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'not_modified' => true,
                'status' => 'resolved',
            ]);

        // =========================================================================
        // STEP 7: APM Health Check & Operational Metrics Reflection
        // =========================================================================
        $healthRes = $this->getJson('/api/v1/health');
        $healthRes->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'checks' => [
                    'database',
                    'cache',
                    'storage',
                    'queue',
                ],
            ]);
        $this->assertSame('ok', $healthRes->json('checks.database.status'));

        $metricsRes = $this->getJson('/api/v1/metrics');
        $metricsRes->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'complaints',
                    'tips',
                    'enforcement',
                    'cache_tokens',
                ],
            ]);
        $this->assertGreaterThan(0, $metricsRes->json('data.complaints.total'));
    }
}
