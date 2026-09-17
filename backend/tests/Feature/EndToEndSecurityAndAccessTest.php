<?php

namespace Tests\Feature;

use App\Models\SubCity;
use App\Models\User;
use App\Models\VolunteerTip;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EndToEndSecurityAndAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unauthenticated_field_endpoints_are_rejected(): void
    {
        $endpoints = [
            ['GET', '/api/v1/field/alerts'],
            ['GET', '/api/v1/field/master-data'],
            ['POST', '/api/v1/field/sync'],
            ['POST', '/api/v1/field/attachments'],
            ['GET', '/api/v1/field/my-engagements'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $response = $this->json($method, $uri);
            $response->assertStatus(401);
        }
    }

    public function test_jurisdiction_isolation_for_officer_alerts(): void
    {
        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቂርቆስ', 'name_en' => 'Kirkos']);
        $woreda1 = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create([
            'name_am' => 'ወረዳ 01',
            'name_en' => 'Woreda 01',
            'sub_city_id' => $subCity->id,
        ]);
        $woreda2 = Woreda::where('sub_city_id', $subCity->id)->where('id', '!=', $woreda1->id)->first() 
            ?? Woreda::create([
                'name_am' => 'ወረዳ 02',
                'name_en' => 'Woreda 02',
                'sub_city_id' => $subCity->id,
            ]);

        $officerWoreda1 = User::create([
            'name' => 'Officer One',
            'email' => 'officer1.' . uniqid() . '@example.com',
            'username' => 'officer1.' . uniqid(),
            'password' => bcrypt('password'),
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda1->id,
        ]);

        $officerWoreda2 = User::create([
            'name' => 'Officer Two',
            'email' => 'officer2.' . uniqid() . '@example.com',
            'username' => 'officer2.' . uniqid(),
            'password' => bcrypt('password'),
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda2->id,
        ]);

        // Create urgent tip in Woreda 1
        $tipWoreda1 = VolunteerTip::create([
            'tip_code' => 'TIP-' . date('Ymd') . '-' . rand(1000, 9999),
            'local_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'violation_type' => 'illegal_trade',
            'urgency_level' => 'immediate',
            'violation_location' => 'Woreda 1 Sector 4',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda1->id,
            'violation_date' => now()->toDateString(),
            'reported_date' => now()->toDateString(),
            'received_by' => $officerWoreda1->id,
            'status' => 'pending',
        ]);

        // Officer 1 sees tip in alert feed
        Sanctum::actingAs($officerWoreda1);
        $res1 = $this->getJson('/api/v1/field/alerts');
        $res1->assertStatus(200);
        $tipIds1 = collect($res1->json('data.tips'))->pluck('id')->all();
        $this->assertContains($tipWoreda1->id, $tipIds1);

        // Officer 2 does NOT see Woreda 1 alert in their woreda-scoped feed
        Sanctum::actingAs($officerWoreda2);
        $res2 = $this->getJson('/api/v1/field/alerts');
        $res2->assertStatus(200);
        $tipIds2 = collect($res2->json('data.tips'))->pluck('id')->all();
        $this->assertNotContains($tipWoreda1->id, $tipIds2);
    }

    public function test_invalid_and_not_found_portal_lookups(): void
    {
        // Non-existent complaint ticket
        $resComplaint = $this->getJson('/api/v1/portal/complaints/CMP-99999999-0000');
        $resComplaint->assertStatus(404)
            ->assertJson([
                'success' => false,
            ]);

        // Non-existent live complaint
        $resLive = $this->getJson('/api/v1/portal/complaints/CMP-99999999-0000/live');
        $resLive->assertStatus(404)
            ->assertJson([
                'success' => false,
            ]);

        // Non-existent anonymous tip token
        $resTip = $this->getJson('/api/v1/portal/tips/NONEXISTENT-TOKEN-9999');
        $resTip->assertStatus(404)
            ->assertJson([
                'success' => false,
            ]);
    }
}
