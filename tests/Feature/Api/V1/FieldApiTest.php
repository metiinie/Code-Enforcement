<?php

namespace Tests\Feature\Api\V1;

use App\Models\Campaign;
use App\Models\SubCity;
use App\Models\User;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FieldApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_field_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/field/master-data')->assertStatus(401);
        $this->postJson('/api/v1/field/sync', ['records' => []])->assertStatus(401);
        $this->postJson('/api/v1/field/attachments')->assertStatus(401);
        $this->getJson('/api/v1/field/my-engagements')->assertStatus(401);
    }

    public function test_authenticated_field_officer_can_fetch_master_data(): void
    {
        $user = User::first() ?? User::create([
            'name' => 'Field Officer',
            'email' => 'officer.field@example.com',
            'password' => bcrypt('password'),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/field/master-data?since=' . urlencode(now()->subDay()->toIso8601String()));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'server_time',
                    'cached_at',
                    'is_delta',
                    'campaigns',
                    'sub_cities',
                    'woredas',
                    'violation_types',
                ],
            ])
            ->assertJson([
                'data' => [
                    'is_delta' => true,
                ],
            ]);
    }

    public function test_authenticated_field_officer_can_sync_records(): void
    {
        $user = User::first() ?? User::create([
            'name' => 'Sync Officer',
            'email' => 'sync.officer@example.com',
            'password' => bcrypt('password'),
        ]);

        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'አራዳ', 'name_en' => 'Arada']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 1', 'name_en' => 'Woreda 1', 'sub_city_id' => $subCity->id]);
        $campaign = Campaign::first() ?? Campaign::create([
            'name_am' => 'የፅዳት ንቅናቄ',
            'name_en' => 'Cleanliness Movement',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'status' => 'active',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'created_by' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $localUuid = (string) Str::uuid();

        $payload = [
            'records' => [
                [
                    'record_type' => 'awareness_engagement',
                    'local_uuid' => $localUuid,
                    'campaign_id' => $campaign->id,
                    'engagement_type' => 'house_to_house',
                    'sub_city_id' => $subCity->id,
                    'woreda_id' => $woreda->id,
                    'block_number' => 'Block 7',
                    'violation_type' => 'illegal_trade',
                    'citizen_name' => 'ደረጀ ሞላ',
                    'citizen_gender' => 'male',
                    'citizen_age' => 35,
                    'headcount' => 1,
                    'session_datetime' => now()->toDateTimeString(),
                    'round_number' => 1,
                    'attendees' => [],
                ],
            ],
        ];

        $response = $this->postJson('/api/v1/field/sync', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'results' => [
                    [
                        'local_uuid' => $localUuid,
                        'status' => 'synced',
                        'server_version' => 1,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('awareness_engagements', [
            'local_uuid' => $localUuid,
            'citizen_name' => 'ደረጀ ሞላ',
        ]);
    }

    public function test_authenticated_field_officer_can_sync_volunteer_tip(): void
    {
        $user = User::first() ?? User::create([
            'name' => 'Tip Officer',
            'email' => 'tip.officer@example.com',
            'password' => bcrypt('password'),
        ]);

        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቂርቆስ', 'name_en' => 'Kirkos']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 2', 'name_en' => 'Woreda 2', 'sub_city_id' => $subCity->id]);

        Sanctum::actingAs($user);

        $localUuid = (string) Str::uuid();

        $payload = [
            'records' => [
                [
                    'record_type' => 'volunteer_tip',
                    'local_uuid' => $localUuid,
                    'violation_type' => 'illegal_construction',
                    'violation_location' => 'ቀበሌ 03 አጠገብ',
                    'sub_city_id' => $subCity->id,
                    'woreda_id' => $woreda->id,
                    'block_number' => 'Block 4',
                    'violation_date' => now()->toDateString(),
                    'reported_date' => now()->toDateString(),
                    'suspect_name' => 'አቶ ከበደ',
                    'is_anonymous' => false,
                    'volunteer_name' => 'ሻለቃ ደሳለኝ',
                ],
            ],
        ];

        $response = $this->postJson('/api/v1/field/sync', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'results' => [
                    [
                        'local_uuid' => $localUuid,
                        'status' => 'synced',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('volunteer_tips', [
            'local_uuid' => $localUuid,
            'violation_type' => 'illegal_construction',
            'suspect_name' => 'አቶ ከበደ',
        ]);
    }

    public function test_field_officer_can_update_record_with_conflict_resolution(): void
    {
        $user = User::first() ?? User::create([
            'name' => 'Conflict Officer',
            'email' => 'conflict.officer@example.com',
            'password' => bcrypt('password'),
        ]);

        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቦሌ', 'name_en' => 'Bole']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 3', 'name_en' => 'Woreda 3', 'sub_city_id' => $subCity->id]);
        $campaign = Campaign::first() ?? Campaign::create([
            'name_am' => 'የዘመቻ ስራ',
            'name_en' => 'Operation Alpha',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'status' => 'active',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'created_by' => $user->id,
        ]);

        Sanctum::actingAs($user);

        $localUuid = (string) Str::uuid();

        // 1. Initial Sync
        $initialPayload = [
            'records' => [
                [
                    'record_type' => 'awareness_engagement',
                    'local_uuid' => $localUuid,
                    'campaign_id' => $campaign->id,
                    'engagement_type' => 'coffee_ceremony',
                    'sub_city_id' => $subCity->id,
                    'woreda_id' => $woreda->id,
                    'violation_type' => 'road_safety',
                    'citizen_name' => ' የመጀመሪያ ስም',
                    'headcount' => 5,
                    'session_datetime' => now()->toDateTimeString(),
                    'round_number' => 1,
                ],
            ],
        ];

        $this->postJson('/api/v1/field/sync', $initialPayload)->assertStatus(200);

        // 2. Duplicate sync without update flags -> returns skipped
        $skipResponse = $this->postJson('/api/v1/field/sync', $initialPayload);
        $skipResponse->assertStatus(200)
            ->assertJson([
                'results' => [
                    [
                        'local_uuid' => $localUuid,
                        'status' => 'skipped',
                    ],
                ],
            ]);

        // 3. Update sync with resolution_strategy = client_wins
        $updatePayload = [
            'records' => [
                [
                    'record_type' => 'awareness_engagement',
                    'local_uuid' => $localUuid,
                    'campaign_id' => $campaign->id,
                    'engagement_type' => 'coffee_ceremony',
                    'sub_city_id' => $subCity->id,
                    'woreda_id' => $woreda->id,
                    'violation_type' => 'road_safety',
                    'citizen_name' => 'የተሻሻለ ስም',
                    'headcount' => 12,
                    'session_datetime' => now()->toDateTimeString(),
                    'resolution_strategy' => 'client_wins',
                    'is_update' => true,
                ],
            ],
        ];

        $updateResponse = $this->postJson('/api/v1/field/sync', $updatePayload);
        $updateResponse->assertStatus(200)
            ->assertJson([
                'results' => [
                    [
                        'local_uuid' => $localUuid,
                        'status' => 'updated',
                        'server_version' => 2,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('awareness_engagements', [
            'local_uuid' => $localUuid,
            'citizen_name' => 'የተሻሻለ ስም',
            'headcount' => 12,
            'server_version' => 2,
        ]);
    }

    public function test_authenticated_field_officer_can_upload_attachment(): void
    {
        Storage::fake('public');

        $user = User::first() ?? User::create([
            'name' => 'Media Officer',
            'email' => 'media.officer@example.com',
            'password' => bcrypt('password'),
        ]);

        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->image('evidence_photo.jpg', 800, 600);
        $attachmentUuid = (string) Str::uuid();
        $parentUuid = (string) Str::uuid();

        $response = $this->post('/api/v1/field/attachments', [
            'file' => $file,
            'local_uuid' => $attachmentUuid,
            'entity_type' => 'volunteer_tip',
            'entity_uuid' => $parentUuid,
            'caption' => 'የፎቶ ማስረጃ',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'local_uuid' => $attachmentUuid,
                    'status' => 'synced',
                ],
            ]);

        $this->assertDatabaseHas('field_attachments', [
            'local_uuid' => $attachmentUuid,
            'entity_uuid' => $parentUuid,
            'entity_type' => 'volunteer_tip',
            'uploaded_by' => $user->id,
        ]);

        // Idempotent re-upload test
        $idempotentResponse = $this->post('/api/v1/field/attachments', [
            'file' => $file,
            'local_uuid' => $attachmentUuid,
            'entity_type' => 'volunteer_tip',
            'entity_uuid' => $parentUuid,
        ]);

        $idempotentResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'local_uuid' => $attachmentUuid,
                    'status' => 'synced',
                ],
            ]);
    }
}
