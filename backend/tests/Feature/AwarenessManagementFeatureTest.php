<?php

namespace Tests\Feature;

use App\Models\AwarenessEngagement;
use App\Models\Campaign;
use App\Models\SubCity;
use App\Models\User;
use App\Models\VolunteerTip;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AwarenessManagementFeatureTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected SubCity $subCity;
    protected Woreda $woreda;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::role('super_admin')->first();
        if (!$this->superAdmin) {
            $this->superAdmin = User::factory()->create();
            $this->superAdmin->assignRole('super_admin');
        }

        $this->subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቂርቆስ', 'name_en' => 'Kirkos', 'name_om' => 'Qirqoos']);
        $this->woreda = Woreda::where('sub_city_id', $this->subCity->id)->first() ?? Woreda::create([
            'name_am'     => 'ወረዳ 01',
            'name_en'     => 'Woreda 01',
            'name_om'     => 'Aanaa 01',
            'sub_city_id' => $this->subCity->id,
        ]);
    }

    public function test_super_admin_can_access_campaigns_list_and_create(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin/campaigns');
        $response->assertSuccessful();

        $responseCreate = $this->actingAs($this->superAdmin)->get('/admin/campaigns/create');
        $responseCreate->assertSuccessful();
    }

    public function test_super_admin_can_access_awareness_engagements_list_and_create(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin/awareness-engagements');
        $response->assertSuccessful();

        $responseCreate = $this->actingAs($this->superAdmin)->get('/admin/awareness-engagements/create');
        $responseCreate->assertSuccessful();
    }

    public function test_super_admin_can_access_information_log_intelligence_page(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin/awareness-log-analytic');
        $response->assertSuccessful();
    }

    public function test_campaign_and_engagement_relationships_and_reach_metrics(): void
    {
        $campaign = Campaign::create([
            'name_am'        => 'የሙከራ ዘመቻ',
            'name_en'        => 'Test Campaign',
            'category'       => 'house_to_house',
            'sub_city_id'    => $this->subCity->id,
            'woreda_id'      => $this->woreda->id,
            'start_date'     => today(),
            'end_date'       => today()->addDays(7),
            'status'         => 'active',
            'created_by'     => $this->superAdmin->id,
        ]);

        $engagement = AwarenessEngagement::create([
            'campaign_id'      => $campaign->id,
            'engagement_type'  => 'house_to_house',
            'sub_city_id'      => $this->subCity->id,
            'woreda_id'        => $this->woreda->id,
            'block_number'     => 'Block 12',
            'violation_type'   => 'illegal_construction',
            'round_number'     => 1,
            'citizen_name'     => 'Abebe Bikila',
            'citizen_gender'   => 'male',
            'citizen_age'      => 34,
            'session_datetime' => now(),
            'status'           => 'approved',
            'created_by'       => $this->superAdmin->id,
        ]);

        $tip = VolunteerTip::create([
            'engagement_id'      => $engagement->id,
            'suspect_name'       => 'Suspect Doe',
            'violation_type'     => 'illegal_construction',
            'violation_location' => 'Block 12, Kebele 04',
            'sub_city_id'        => $this->subCity->id,
            'woreda_id'          => $this->woreda->id,
            'violation_date'     => today(),
            'reported_date'      => today(),
            'volunteer_name'     => 'Dawit',
            'received_by'        => $this->superAdmin->id,
            'status'             => 'pending',
            'urgency_level'      => 'high',
        ]);

        $this->assertEquals($campaign->id, $engagement->campaign->id);
        $this->assertCount(1, $campaign->engagements);
        $this->assertCount(1, $engagement->volunteerTips);
        $this->assertEquals($engagement->id, $tip->engagement->id);

        // Verify view page renders successfully
        $viewResponse = $this->actingAs($this->superAdmin)->get("/admin/campaigns/{$campaign->id}");
        $viewResponse->assertSuccessful();

        $viewEngResponse = $this->actingAs($this->superAdmin)->get("/admin/awareness-engagements/{$engagement->id}");
        $viewEngResponse->assertSuccessful();
    }

    public function test_trilingual_localization_renders_for_awareness_management(): void
    {
        // 1. English
        session(['locale' => 'en']);
        app()->setLocale('en');
        $this->assertEquals('Awareness Management', __('Awareness Management'));
        $this->assertEquals('Campaigns', __('Campaigns'));
        $this->assertEquals('Engagement Logs', __('Engagement Logs'));
        $this->assertEquals('Information Log', __('Information Log'));
        $this->assertEquals('House to House', __('House to House'));
        $this->assertEquals('Coffee Ceremony', __('Coffee Ceremony'));
        $this->assertEquals('Organization', __('Organization'));

        // 2. Amharic
        session(['locale' => 'am']);
        app()->setLocale('am');
        $this->assertEquals('የግንዛቤ ማስጨበጫ', __('Awareness Management'));
        $this->assertEquals('ዘመቻዎች', __('Campaigns'));
        $this->assertEquals('የተሳትፎ ምዝገባ', __('Engagement Logs'));
        $this->assertEquals('የግንዛቤ መረጃ ትንታኔ', __('Information Log'));
        $this->assertEquals('ቤት ለቤት', __('House to House'));
        $this->assertEquals('ቡና ጠጡ', __('Coffee Ceremony'));
        $this->assertEquals('በአደረጃጀት', __('Organization'));

        // 3. Afaan Oromoo
        session(['locale' => 'om']);
        app()->setLocale('om');
        $this->assertEquals('Hoggansa Hubannoo', __('Awareness Management'));
        $this->assertEquals('Duulawwan', __('Campaigns'));
        $this->assertEquals('Galmeewwan Hirmaannaa', __('Engagement Logs'));
        $this->assertEquals('Galmee Odeeffannoo Hubannoo', __('Information Log'));
        $this->assertEquals('Manaa Manatti', __('House to House'));
        $this->assertEquals('Sirna Bunaa', __('Coffee Ceremony'));
        $this->assertEquals('Jaarmiyaa', __('Organization'));
    }
}

