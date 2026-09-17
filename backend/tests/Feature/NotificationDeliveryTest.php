<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\SmsMessage;
use App\Models\SubCity;
use App\Models\Tip;
use App\Models\User;
use App\Models\VolunteerTip;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationDeliveryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_complaint_status_change_creates_sms_notification_record(): void
    {
        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቦሌ', 'name_en' => 'Bole']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 1', 'name_en' => 'Woreda 1', 'sub_city_id' => $subCity->id]);

        $complaint = Complaint::create([
            'ticket_number' => 'CMP-' . now()->format('Ymd') . '-7777',
            'full_name' => 'ዮናስ ታደሰ',
            'phone' => '0911223344',
            'email' => 'yonas@example.com',
            'subject' => 'የህገወጥ ንግድ አቤቱታ',
            'priority' => 'high',
            'complaint_type' => 'harassment',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'incident_location' => 'ቦሌ መድኃኔዓለም',
            'incident_date' => now()->toDateString(),
            'description' => 'የመንገድ መዝጋት ችግር',
            'status' => 'pending',
        ]);

        // Status update triggers ComplaintStatusUpdated event and SendComplaintStatusNotification listener
        $complaint->update(['status' => 'resolved']);

        $this->assertDatabaseHas('sms_messages', [
            'to' => '251911223344',
            'notifiable_type' => Complaint::class,
            'notifiable_id' => $complaint->id,
            'template_key' => 'complaint_status_updated',
        ]);

        $sms = SmsMessage::where('notifiable_id', $complaint->id)
            ->where('template_key', 'complaint_status_updated')
            ->first();

        $this->assertNotNull($sms);
        $this->assertStringContainsString($complaint->ticket_number, $sms->body);
        $this->assertStringContainsString('እልባት አግኝቷል', $sms->body);
    }

    public function test_complaint_assigned_creates_sms_notification_record(): void
    {
        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'አራዳ', 'name_en' => 'Arada']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 1', 'name_en' => 'Woreda 1', 'sub_city_id' => $subCity->id]);

        $officer = User::create([
            'name' => 'ኢንስፔክተር ሰለሞን',
            'email' => 'solomon.ins@example.com',
            'username' => 'solomon.ins',
            'password' => bcrypt('password'),
        ]);

        $complaint = Complaint::create([
            'ticket_number' => 'CMP-' . now()->format('Ymd') . '-8888',
            'full_name' => 'ስንታየሁ በቀለ',
            'phone' => '0912345678',
            'email' => 'sintayehu@example.com',
            'subject' => 'የግንባታ ደንብ መተላለፍ',
            'priority' => 'urgent',
            'complaint_type' => 'wrongful_conduct',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'incident_location' => 'ፒያሳ አካባቢ',
            'incident_date' => now()->toDateString(),
            'description' => 'ያለ ፈቃድ የተጀመረ ግንባታ',
            'status' => 'pending',
        ]);

        // Assign complaint to officer
        $complaint->update([
            'assigned_to' => $officer->id,
            'status' => 'assigned',
        ]);

        $this->assertDatabaseHas('sms_messages', [
            'to' => '251912345678',
            'notifiable_type' => Complaint::class,
            'notifiable_id' => $complaint->id,
            'template_key' => 'complaint_assigned',
        ]);

        $sms = SmsMessage::where('notifiable_id', $complaint->id)
            ->where('template_key', 'complaint_assigned')
            ->first();

        $this->assertNotNull($sms);
        $this->assertStringContainsString('ኢንስፔክተር ሰለሞን', $sms->body);
    }

    public function test_tip_status_change_creates_sms_notification_record(): void
    {
        $tip = Tip::create([
            'tip_number' => 'TIP-' . now()->format('Ymd') . '-3344',
            'tip_source' => Tip::SOURCE_PUBLIC,
            'caller_phone' => '0933445566',
            'tip_type' => 'illegal_trade',
            'urgency_level' => 'high',
            'location' => 'መርካቶ',
            'sub_city' => 'አዲስ ከተማ',
            'woreda' => '02',
            'description' => 'የህገወጥ ንግድ ጥቆማ',
            'status' => Tip::STATUS_PENDING,
        ]);

        $tip->update(['status' => Tip::STATUS_UNDER_INVESTIGATION]);

        $this->assertDatabaseHas('sms_messages', [
            'to' => '251933445566',
            'notifiable_type' => Tip::class,
            'notifiable_id' => $tip->id,
            'template_key' => 'tip_status_updated',
        ]);

        $sms = SmsMessage::where('notifiable_id', $tip->id)
            ->where('template_key', 'tip_status_updated')
            ->first();

        $this->assertNotNull($sms);
        $this->assertStringContainsString($tip->tip_number, $sms->body);
    }

    public function test_live_complaint_tracking_endpoint(): void
    {
        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቂርቆስ', 'name_en' => 'Kirkos']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 3', 'name_en' => 'Woreda 3', 'sub_city_id' => $subCity->id]);

        $officer = User::create([
            'name' => 'Officer Almaz',
            'email' => 'officer.almaz@example.com',
            'username' => 'officer.almaz',
            'password' => bcrypt('password'),
        ]);

        $complaint = Complaint::create([
            'ticket_number' => 'CMP-' . now()->format('Ymd') . '-9999',
            'full_name' => 'ማርታ ኃይሌ',
            'phone' => '0944556677',
            'email' => 'marta@example.com',
            'subject' => 'የጫጫታ አቤቱታ',
            'priority' => 'medium',
            'complaint_type' => 'harassment',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'incident_location' => 'ሜክሲኮ አደባባይ',
            'incident_date' => now()->toDateString(),
            'description' => 'የድምፅ ብክለት',
            'status' => 'assigned',
            'assigned_to' => $officer->id,
        ]);

        // Initial live query
        $res = $this->getJson("/api/v1/portal/complaints/{$complaint->ticket_number}/live");
        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'not_modified' => false,
                'data' => [
                    'ticket_number' => $complaint->ticket_number,
                    'status' => 'assigned',
                    'assigned_to_name' => 'Officer Almaz',
                ],
            ]);

        // Conditional request with ?since in the future
        $futureTimestamp = now()->addHour()->toIso8601String();
        $condRes = $this->getJson("/api/v1/portal/complaints/{$complaint->ticket_number}/live?since=" . urlencode($futureTimestamp));
        $condRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'not_modified' => true,
                'status' => 'assigned',
            ]);
    }

    public function test_authenticated_field_officer_can_fetch_alerts(): void
    {
        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ጉለሌ', 'name_en' => 'Gulele']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 5', 'name_en' => 'Woreda 5', 'sub_city_id' => $subCity->id]);

        $officer = User::create([
            'name' => 'Alert Officer',
            'email' => 'alert.officer@example.com',
            'username' => 'alert.officer',
            'password' => bcrypt('password'),
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
        ]);

        Sanctum::actingAs($officer);

        // Create an urgent volunteer tip in this woreda
        VolunteerTip::create([
            'local_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'violation_type' => 'illegal_land_invasion',
            'violation_location' => 'ጉለሌ እፅዋት ማዕከል ጀርባ',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'violation_date' => now()->toDateString(),
            'reported_date' => now()->toDateString(),
            'urgency_level' => 'immediate',
            'status' => 'pending',
            'received_by' => $officer->id,
        ]);

        $res = $this->getJson('/api/v1/field/alerts');
        $res->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'total_alerts',
                    'tips',
                    'complaints',
                    'checked_at',
                ],
            ]);

        $this->assertGreaterThanOrEqual(1, $res->json('data.total_alerts'));
    }

    public function test_notification_listeners_implement_should_queue(): void
    {
        $complaintListener = app(\App\Domain\Complaints\Listeners\SendComplaintStatusNotification::class);
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $complaintListener);
        $this->assertEquals(config('sms.queue', 'default'), $complaintListener->queue);
        $this->assertEquals(3, $complaintListener->tries);

        $tipListener = app(\App\Domain\Tips\Listeners\SendTipStatusNotification::class);
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $tipListener);
        $this->assertEquals(config('sms.queue', 'default'), $tipListener->queue);
        $this->assertEquals(3, $tipListener->tries);
    }
}
