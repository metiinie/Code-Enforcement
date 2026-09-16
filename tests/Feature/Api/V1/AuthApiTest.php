<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_login_with_valid_email(): void
    {
        $user = User::factory()->create([
            'email' => 'officer.test@aalea.gov.et',
            'username' => 'officertest',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'officer.test@aalea.gov.et',
            'password' => 'Secret123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'email' => 'officer.test@aalea.gov.et',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'roles'],
                ],
            ]);
    }

    public function test_user_can_login_with_valid_username(): void
    {
        $user = User::factory()->create([
            'email' => 'officer.user@aalea.gov.et',
            'username' => 'paramilitary99',
            'password' => Hash::make('FieldPass456!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'paramilitary99',
            'password' => 'FieldPass456!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'username' => 'paramilitary99',
                    ],
                ],
            ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'wrongpass@aalea.gov.et',
            'password' => Hash::make('CorrectPassword123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'wrongpass@aalea.gov.et',
            'password' => 'WrongPassword',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['login']);
    }

    public function test_authenticated_user_can_fetch_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Commander Daniel',
            'email' => 'daniel.commander@aalea.gov.et',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/auth/user');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => 'Commander Daniel',
                        'email' => 'daniel.commander@aalea.gov.et',
                    ],
                ],
            ]);
    }

    public function test_unauthenticated_user_cannot_fetch_profile(): void
    {
        $response = $this->getJson('/api/v1/auth/user');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logged out successfully.',
            ]);
    }
}
