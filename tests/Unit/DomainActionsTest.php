<?php

namespace Tests\Unit;

use App\Domain\Complaints\Actions\CreateComplaintAction;
use App\Domain\Complaints\DTOs\ComplaintData;
use App\Domain\Tips\Actions\SubmitPublicTipAction;
use App\Domain\Tips\DTOs\PublicTipData;
use App\Domain\Awareness\Actions\RecordEngagementAction;
use App\Domain\Awareness\DTOs\EngagementData;
use App\Models\Campaign;
use App\Models\SubCity;
use App\Models\User;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DomainActionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_create_complaint_action_persists_complaint(): void
    {
        $dto = ComplaintData::fromArray([
            'full_name' => 'ተፈራ አዳነ',
            'email' => 'tefera@example.com',
            'phone' => '+251911000000',
            'complaint_type' => 'illegal_trade',
            'incident_date' => now()->toDateString(),
            'incident_location' => 'Bole Medhanealem',
            'subject' => 'Illegal sidewalk kiosk',
            'description' => 'Operating without municipal commercial permit',
            'priority' => 'high',
        ]);

        $action = new CreateComplaintAction();
        $complaint = $action->execute($dto);

        $this->assertNotNull($complaint->id);
        $this->assertStringStartsWith('CMP-', $complaint->ticket_number);
        $this->assertEquals('tefera@example.com', $complaint->email);
        $this->assertEquals('pending', $complaint->status);
    }

    public function test_submit_public_tip_action_persists_tip(): void
    {
        $dto = new PublicTipData(
            tipType: 'illegal_construction',
            location: 'Yeka Sub-city Woreda 03',
            description: 'Unlicensed construction encroaching public pavement',
            urgencyLevel: 'high',
            isAnonymous: true,
        );

        $action = new SubmitPublicTipAction();
        $result = $action->execute($dto);

        $tip = $result['tip'];
        $this->assertNotNull($tip->id);
        $this->assertStringStartsWith('TIP-', $tip->tip_number);
        $this->assertTrue($tip->is_anonymous);
        $this->assertEquals('public', $tip->tip_source);
        $this->assertNotNull($tip->access_token);
        $this->assertNotNull($result['tracking_url']);
    }

    public function test_record_engagement_action_persists_with_attendees(): void
    {
        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'አራዳ', 'name_en' => 'Arada']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 1', 'name_en' => 'Woreda 1', 'sub_city_id' => $subCity->id]);
        $user = User::first() ?? User::create(['name' => 'Officer', 'email' => 'officer@example.com', 'password' => bcrypt('password')]);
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

        $dto = new EngagementData(
            campaignId: $campaign->id,
            engagementType: 'house_to_house',
            subCityId: $subCity->id,
            woredaId: $woreda->id,
            violationType: 'illegal_trade',
            sessionDatetime: now()->toDateTimeString(),
            createdBy: $user->id,
            localUuid: (string) \Illuminate\Support\Str::uuid(),
            citizenName: 'ካሳሁን ዳዊት',
            citizenGender: 'male',
            citizenAge: 40,
            headcount: 1,
            attendees: [
                ['name_am' => 'ሰናይት ተስፋዬ', 'gender' => 'female', 'age' => 38],
            ],
            status: 'draft'
        );

        $action = new RecordEngagementAction();
        $engagement = $action->execute($dto);

        $this->assertNotNull($engagement->id);
        $this->assertStringStartsWith('ENG-', $engagement->engagement_code);
        $this->assertEquals('house_to_house', $engagement->engagement_type);
        $this->assertCount(1, $engagement->attendees);
        $this->assertEquals('ሰናይት ተስፋዬ', $engagement->attendees->first()->name_am);
    }
}
