<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_register_and_provision_organization(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'أحمد الخياط',
            'email'                 => 'ahmed@tailorshop.test',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'organization_name'     => 'خياطة الأناقة',
            'currency'              => 'YER',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user'         => ['id', 'name', 'email'],
                'organization' => ['id', 'name', 'slug'],
                'token',
            ]);

        $this->assertDatabaseHas('users', ['email' => 'ahmed@tailorshop.test']);
        $this->assertDatabaseHas('organizations', ['name' => 'خياطة الأناقة']);
        $this->assertDatabaseHas('subscriptions', ['status' => 'trial']);
    }

    public function test_user_can_login_and_fetch_profile(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name'                  => 'سالم',
            'email'                 => 'salem@test.com',
            'password'              => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
            'organization_name'     => 'دار الخياطة',
        ])->assertStatus(201);

        $login = $this->postJson('/api/v1/auth/login', [
            'email'    => 'salem@test.com',
            'password' => 'Secret1234!',
        ]);

        $login->assertStatus(200)
            ->assertJsonStructure(['token', 'user', 'organizations']);

        $token = $login->json('token');
        $orgId = $login->json('organizations.0.id');

        $me = $this->withToken($token)
            ->withHeader('X-Organization-ID', $orgId)
            ->getJson('/api/v1/auth/me');

        $me->assertStatus(200)
            ->assertJsonPath('user.email', 'salem@test.com')
            ->assertJsonPath('organization.id', $orgId);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email'    => 'wrong@test.com',
            'password' => bcrypt('CorrectPass123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'wrong@test.com',
            'password' => 'WrongPass999',
        ])->assertStatus(422);
    }
}
