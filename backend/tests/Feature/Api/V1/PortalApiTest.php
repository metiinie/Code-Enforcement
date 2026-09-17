<?php

namespace Tests\Feature\Api\V1;

use App\Models\Announcement;
use App\Models\Complaint;
use App\Models\SiteSetting;
use App\Models\Tip;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PortalApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_get_meta_returns_taxonomy(): void
    {
        $response = $this->getJson('/api/v1/portal/meta');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'sub_cities',
                    'complaint_types',
                    'tip_types',
                    'settings' => [
                        'site_title',
                        'emergency_phone',
                        'support_email',
                        'primary_color',
                        'accent_color',
                    ],
                ],
            ]);
    }

    public function test_post_complaint_creates_complaint_and_returns_ticket(): void
    {
        $payload = [
            'full_name' => 'ያሬድ አበበ',
            'email' => 'yared@example.com',
            'phone' => '+251911223344',
            'complaint_type' => 'illegal_trade',
            'incident_date' => now()->toDateString(),
            'incident_location' => 'Piazza, Arada Sub-City',
            'subject' => 'Unauthorized Street Market',
            'description' => 'Unlicensed vendors blocking emergency vehicular access.',
            'priority' => 'high',
        ];

        $response = $this->postJson('/api/v1/portal/complaints', $payload);

        $response->assertStatus(201)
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

        $ticket = $response->json('data.ticket_number');
        $this->assertDatabaseHas('complaints', [
            'ticket_number' => $ticket,
            'email' => 'yared@example.com',
        ]);
    }

    public function test_get_complaint_status_by_ticket(): void
    {
        $complaint = Complaint::create([
            'full_name' => 'ማርታ ግርማ',
            'email' => 'marta@example.com',
            'phone' => '+251922334455',
            'complaint_type' => 'environmental',
            'incident_date' => now()->toDateString(),
            'incident_location' => 'Kirkos Woreda 04',
            'subject' => 'Illegal Waste Dumping',
            'description' => 'Disposal of commercial refuse in residential stormwater canal.',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        $response = $this->getJson("/api/v1/portal/complaints/{$complaint->ticket_number}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'ticket_number' => $complaint->ticket_number,
                    'description' => 'Disposal of commercial refuse in residential stormwater canal.',
                    'status' => 'pending',
                ],
            ]);
    }

    public function test_post_tip_creates_tip_and_returns_token(): void
    {
        $payload = [
            'tip_type' => 'land_grabbing',
            'location' => 'Yeka Forest Perimeter',
            'description' => 'Encroachment fencing erected without municipal permit.',
            'urgency_level' => 'high',
            'is_anonymous' => true,
        ];

        $response = $this->postJson('/api/v1/portal/tips', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'tip_number',
                    'is_anonymous',
                    'tracking_token',
                    'tracking_url',
                    'created_at',
                ],
            ]);

        $token = $response->json('data.tracking_token');
        $this->assertDatabaseHas('tips', [
            'access_token' => $token,
            'is_anonymous' => true,
        ]);
    }

    public function test_get_tip_status_by_token(): void
    {
        $tip = Tip::create([
            'tip_source' => Tip::SOURCE_PUBLIC,
            'tip_type' => 'drug_activity',
            'location' => 'Mercato area',
            'description' => 'Suspected contraband storage.',
            'urgency_level' => 'immediate',
            'is_anonymous' => true,
            'status' => Tip::STATUS_PENDING,
        ]);

        $response = $this->getJson("/api/v1/portal/tips/{$tip->access_token}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'tip_number' => $tip->tip_number,
                    'tip_type' => 'drug_activity',
                    'status' => 'pending',
                ],
            ]);
    }

    public function test_get_announcements_returns_paginated_list(): void
    {
        Announcement::create([
            'title_am' => 'የአዲስ ዓመት ደንብ ማስከበር ዘመቻ',
            'title_en' => 'New Year Code Enforcement Campaign',
            'content_am' => 'ዝርዝር መግለጫ...',
            'content_en' => 'Detailed announcement...',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/portal/announcements');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
                'meta' => ['current_page', 'last_page', 'total'],
            ]);
    }

    public function test_get_faqs_returns_faq_list(): void
    {
        SiteSetting::set('faqs', json_encode([
            [
                'question_en' => 'How can I report a violation anonymously?',
                'question_am' => 'ያለማንነት ጥቆማ እንዴት መስጠት እችላለሁ?',
                'answer_en' => 'Use the anonymous reporting form on the portal.',
                'answer_am' => 'በድረ-ገጹ ላይ የሚገኘውን የማንነት ያልታወቀ የጥቆማ ቅጽ ይጠቀሙ።',
            ],
        ]));

        $response = $this->getJson('/api/v1/portal/faqs');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => ['question_en', 'question_am', 'answer_en', 'answer_am'],
                ],
            ]);
    }
}
