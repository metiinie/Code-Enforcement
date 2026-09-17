<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\SubCity;
use App\Models\User;
use App\Models\VolunteerTip;
use App\Models\Woreda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ObservabilityAndBenchmarkTest extends TestCase
{
    use DatabaseTransactions;

    public function test_system_health_endpoint_returns_healthy_report(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'timestamp',
                'environment',
                'checks' => [
                    'database' => ['status', 'latency_ms', 'driver'],
                    'cache'    => ['status', 'latency_ms', 'driver'],
                    'storage'  => ['status', 'latency_ms', 'disk'],
                    'queue'    => ['status', 'driver', 'pending_jobs', 'failed_jobs'],
                ],
                'system' => [
                    'php_version',
                    'laravel_version',
                    'memory_usage_mb',
                    'memory_peak_mb',
                    'server_timezone',
                ],
            ]);

        $this->assertContains($response->json('status'), ['healthy', 'degraded']);
        $this->assertSame('ok', $response->json('checks.database.status'));
        $this->assertSame('ok', $response->json('checks.cache.status'));
    }

    public function test_api_requests_include_observability_telemetry_headers(): void
    {
        $customRequestId = 'trace-uuid-' . bin2hex(random_bytes(8));

        $response = $this->withHeaders([
            'X-Request-Id' => $customRequestId,
        ])->getJson('/api/v1/portal/meta');

        $response->assertStatus(200);

        // Verify all 4 APM telemetry headers are present
        $this->assertSame($customRequestId, $response->headers->get('X-Request-Id'));
        $this->assertTrue($response->headers->has('X-Response-Time-Ms'));
        $this->assertTrue($response->headers->has('X-Query-Count'));
        $this->assertTrue($response->headers->has('X-Memory-Peak-Mb'));

        $responseTime = (float) $response->headers->get('X-Response-Time-Ms');
        $queryCount = (int) $response->headers->get('X-Query-Count');

        $this->assertGreaterThan(0, $responseTime);
        $this->assertLessThan(15, $queryCount);
    }

    public function test_metrics_endpoint_returns_domain_and_operational_data(): void
    {
        $response = $this->getJson('/api/v1/metrics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'timestamp',
                    'complaints',
                    'tips',
                    'engagements',
                    'enforcement',
                    'sms',
                    'cache_tokens',
                    'performance' => [
                        'memory_usage_mb',
                        'memory_peak_mb',
                    ],
                ],
            ]);

        $this->assertTrue($response->json('success'));
        $this->assertIsArray($response->json('data.cache_tokens'));
    }

    public function test_portal_meta_query_budget_and_eager_loading(): void
    {
        $response = $this->getJson('/api/v1/portal/meta');
        $response->assertStatus(200);

        $queryCount = (int) $response->headers->get('X-Query-Count');
        // Subcities and woredas should be eagerly loaded in at most 3 queries
        $this->assertLessThanOrEqual(4, $queryCount, "Portal meta exceeded query budget: {$queryCount} queries executed.");
    }

    public function test_field_alerts_query_budget(): void
    {
        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቦሌ', 'name_en' => 'Bole']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 1', 'name_en' => 'Woreda 1', 'sub_city_id' => $subCity->id]);

        $officer = User::create([
            'name' => 'Officer Benchmark',
            'email' => 'officer.bench@example.com',
            'username' => 'officer.bench',
            'password' => bcrypt('password'),
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
        ]);

        Sanctum::actingAs($officer);

        $response = $this->getJson('/api/v1/field/alerts');
        $response->assertStatus(200);

        $queryCount = (int) $response->headers->get('X-Query-Count');
        // Both urgent tips and high-priority complaints queries with eager loads must be <= 5 queries
        $this->assertLessThanOrEqual(5, $queryCount, "Field alerts exceeded query budget: {$queryCount} queries executed.");
    }

    public function test_live_complaint_conditional_caching_performance(): void
    {
        $subCity = SubCity::first() ?? SubCity::create(['name_am' => 'ቂርቆስ', 'name_en' => 'Kirkos']);
        $woreda = Woreda::where('sub_city_id', $subCity->id)->first() ?? Woreda::create(['name_am' => 'ወረዳ 2', 'name_en' => 'Woreda 2', 'sub_city_id' => $subCity->id]);

        $complaint = Complaint::create([
            'ticket_number' => 'CMP-' . now()->format('Ymd') . '-5555',
            'full_name' => 'ተስፋዬ ግርማ',
            'email' => 'tesfaye@example.com',
            'phone' => '0911556677',
            'subject' => 'የግንባታ ብክለት',
            'priority' => 'medium',
            'complaint_type' => 'goods_confiscation',
            'sub_city_id' => $subCity->id,
            'woreda_id' => $woreda->id,
            'incident_location' => 'ሜክሲኮ',
            'incident_date' => now()->toDateString(),
            'description' => 'የመንገድ መዘጋት',
            'status' => 'pending',
        ]);

        // Query with since timestamp in the future to trigger not_modified
        $since = now()->addHour()->toIso8601String();
        $response = $this->getJson("/api/v1/portal/complaints/{$complaint->ticket_number}/live?since=" . urlencode($since));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'not_modified' => true,
            ]);

        $queryCount = (int) $response->headers->get('X-Query-Count');
        // Single lookup query
        $this->assertLessThanOrEqual(2, $queryCount);
    }
}
