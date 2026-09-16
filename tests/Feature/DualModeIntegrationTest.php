<?php

namespace Tests\Feature;

use App\Domain\Complaints\Events\ComplaintAssigned;
use App\Domain\Complaints\Events\ComplaintStatusUpdated;
use App\Domain\Tips\Events\TipStatusUpdated;
use App\Models\Campaign;
use App\Models\Complaint;
use App\Models\SubCity;
use App\Models\Tip;
use App\Models\User;
use App\Models\Woreda;
use App\Services\Cache\WidgetCacheManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DualModeIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_citizen_portal_complaint_lifecycle_reflects_in_admin_and_portal(): void
    {
        Event::fake([
            ComplaintStatusUpdated::class,
            ComplaintAssigned::class,
        ]);

        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቦሌ', 'name_en' => 'Bole']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 1', 'name_en' => 'Woreda 1', 'sub_city_id' => $subCity->id]);

        $officer = User::create([
            'name' => 'Officer Dawit',
            'email' => 'officer.dawit@example.com',
            'username' => 'officer.dawit',
            'password' => bcrypt('password'),
        ]);

        // 1. Citizen submits complaint via REST API
        $payload = [
            'full_name' => 'አበበ ደስታ',
            'email' => 'abebe@example.com',
            'phone' => '0911001122',
            'subject' => 'የደንብ ጥሰት አቤቱታ',
            'priority' => 'medium',
            'complaint_type' => 'harassment',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'incident_location' => 'ቦሌ ሚካኤል አካባቢ',
            'incident_date' => now()->toDateString(),
            'description' => 'የደንብ ጥሰት እና ጫጫታ ተስተውሏል',
        ];

        $postRes = $this->postJson('/api/v1/portal/complaints', $payload);
        $postRes->assertStatus(201);
        $ticket = $postRes->json('data.ticket_number');
        $this->assertNotEmpty($ticket);

        // 2. Citizen tracks complaint initially: unassigned & pending
        $trackRes1 = $this->getJson("/api/v1/portal/complaints/{$ticket}");
        $trackRes1->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'ticket_number' => $ticket,
                    'status' => 'pending',
                    'assigned_to_name' => null,
                ],
            ]);

        // 3. Admin user assigns complaint to Officer Dawit
        $complaint = Complaint::where('ticket_number', $ticket)->firstOrFail();
        $complaint->update([
            'assigned_to' => $officer->id,
            'status' => 'assigned',
        ]);

        // Verify domain events were dispatched by observer
        Event::assertDispatched(ComplaintAssigned::class, function ($event) use ($complaint, $officer) {
            return $event->complaint->id === $complaint->id && $event->assignedToUserId === $officer->id;
        });

        Event::assertDispatched(ComplaintStatusUpdated::class, function ($event) use ($complaint) {
            return $event->complaint->id === $complaint->id && $event->newStatus === 'assigned';
        });

        // 4. Citizen re-tracks complaint: sees assigned status and officer name
        $trackRes2 = $this->getJson("/api/v1/portal/complaints/{$ticket}");
        $trackRes2->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'ticket_number' => $ticket,
                    'status' => 'assigned',
                    'assigned_to_name' => 'Officer Dawit',
                ],
            ]);
    }

    public function test_field_pwa_sync_invalidates_widget_cache_and_links_attachments(): void
    {
        Storage::fake('public');

        $user = User::first() ?? User::create([
            'name' => 'Field Paramilitary',
            'email' => 'paramilitary.test@example.com',
            'username' => 'paramilitary.test',
            'password' => bcrypt('password'),
        ]);

        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቂርቆስ', 'name_en' => 'Kirkos']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 2', 'name_en' => 'Woreda 2', 'sub_city_id' => $subCity->id]);
        $campaign = Campaign::first() ?? Campaign::create([
            'name_am' => 'የደንብ ዘመቻ',
            'name_en' => 'Law Campaign',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'status' => 'active',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'created_by' => $user->id,
        ]);

        Sanctum::actingAs($user);

        // Record initial cache version
        $initialCacheVer = WidgetCacheManager::getVersion('engagements');

        $parentUuid = (string) Str::uuid();

        // 1. Sync field engagement
        $syncPayload = [
            'records' => [
                [
                    'record_type' => 'awareness_engagement',
                    'local_uuid' => $parentUuid,
                    'campaign_id' => $campaign->id,
                    'engagement_type' => 'house_to_house',
                    'sub_city_id' => $subCity->id,
                    'woreda_id' => $woreda->id,
                    'violation_type' => 'illegal_construction',
                    'session_datetime' => now()->toDateTimeString(),
                    'headcount' => 8,
                    'citizen_name' => 'ተስፋዬ ረዳ',
                ],
            ],
        ];

        $syncRes = $this->postJson('/api/v1/field/sync', $syncPayload);
        $syncRes->assertStatus(200);

        // Verify cache version was bumped by observer
        $this->assertGreaterThan($initialCacheVer, WidgetCacheManager::getVersion('engagements'));

        // 2. Upload photo attachment for the engagement
        $file = UploadedFile::fake()->image('construction_evidence.jpg', 640, 480);
        $attachmentUuid = (string) Str::uuid();

        $attRes = $this->post('/api/v1/field/attachments', [
            'file' => $file,
            'local_uuid' => $attachmentUuid,
            'entity_type' => 'awareness_engagement',
            'entity_uuid' => $parentUuid,
            'caption' => 'ያለ ፈቃድ የተጀመረ ግንባታ',
        ]);

        $attRes->assertStatus(201);

        $this->assertDatabaseHas('awareness_engagements', [
            'local_uuid' => $parentUuid,
            'citizen_name' => 'ተስፋዬ ረዳ',
        ]);

        $this->assertDatabaseHas('field_attachments', [
            'local_uuid' => $attachmentUuid,
            'entity_uuid' => $parentUuid,
            'entity_type' => 'awareness_engagement',
        ]);
    }

    public function test_tip_status_transition_triggers_domain_event(): void
    {
        Event::fake([TipStatusUpdated::class]);

        $tip = Tip::create([
            'tip_number' => 'TIP-' . now()->format('Ymd') . '-0099',
            'tip_source' => Tip::SOURCE_PUBLIC,
            'tip_type' => 'illegal_trade',
            'urgency_level' => 'high',
            'location' => 'አራዳ ጊዮርጊስ አካባቢ',
            'sub_city' => 'አራዳ',
            'woreda' => '01',
            'description' => 'የህገወጥ ንግድ ጥቆማ ዝርዝር',
            'status' => Tip::STATUS_PENDING,
        ]);

        $tip->update(['status' => Tip::STATUS_UNDER_INVESTIGATION]);

        Event::assertDispatched(TipStatusUpdated::class, function ($event) use ($tip) {
            return $event->tip->id === $tip->id && $event->newStatus === Tip::STATUS_UNDER_INVESTIGATION;
        });
    }
}
