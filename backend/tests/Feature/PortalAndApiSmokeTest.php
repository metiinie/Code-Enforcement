<?php

namespace Tests\Feature;

use Tests\TestCase;

class PortalAndApiSmokeTest extends TestCase
{
    public function test_health_check_returns_healthy(): void
    {
        $response = $this->get('/health');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'healthy',
            ]);
    }

    public function test_public_home_loads(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_complaint_submit_page_loads(): void
    {
        $response = $this->get('/complaint/submit');

        $response->assertStatus(200);
    }

    public function test_tip_submit_page_loads(): void
    {
        $response = $this->get('/tip/submit');

        $response->assertStatus(200);
    }

    public function test_offline_api_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/field/master-data');

        $response->assertStatus(401);
    }

    public function test_admin_login_page_loads(): void
    {
        $response = $this->get('/admin/login');

        $response->assertStatus(200);
    }
}
