<?php

namespace Tests\Feature\Api\V1;

use App\Models\Campaign;
use App\Models\SubCity;
use App\Models\User;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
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

        $response = $this->getJson('/api/v1/field/master-data');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'cached_at',
                    'campaigns',
                    'sub_cities',
                    'woredas',
                    'violation_types',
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
                    ],
                ],
            ]);

        $this->assertDatabaseHas('awareness_engagements', [
            'local_uuid' => $localUuid,
            'citizen_name' => 'ደረጀ ሞላ',
        ]);
    }
}
