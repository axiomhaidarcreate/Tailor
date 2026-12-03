<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Organization;
use App\Models\User;
use App\Services\OrganizationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $ownerA;
    private Organization $orgA;
    private User $ownerB;
    private Organization $orgB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $orgService = app(OrganizationService::class);

        $this->ownerA = User::factory()->create(['email' => 'ownera@test.com']);
        $this->orgA   = $orgService->createOrganization($this->ownerA, ['name' => 'Org A', 'currency' => 'YER']);

        $this->ownerB = User::factory()->create(['email' => 'ownerb@test.com']);
        $this->orgB   = $orgService->createOrganization($this->ownerB, ['name' => 'Org B', 'currency' => 'SAR']);
    }

    public function test_user_cannot_access_another_organization_via_header(): void
    {
        $tokenA = $this->ownerA->createToken('test')->plainTextToken;

        // Owner A tries to spoof X-Organization-ID to Org B
        $response = $this->withToken($tokenA)
            ->withHeader('X-Organization-ID', $this->orgB->id)
            ->getJson('/api/v1/customers');

        $response->assertStatus(403);
    }

    public function test_tenant_scope_isolates_customers_between_organizations(): void
    {
        $customerA = Customer::create([
            'organization_id' => $this->orgA->id,
            'name'            => 'عميل المؤسسة أ',
            'phone'           => '777111222',
        ]);

        $customerB = Customer::create([
            'organization_id' => $this->orgB->id,
            'name'            => 'عميل المؤسسة ب',
            'phone'           => '777333444',
        ]);

        $tokenA = $this->ownerA->createToken('test')->plainTextToken;

        // Owner A lists customers: should only see customerA
        $list = $this->withToken($tokenA)
            ->withHeader('X-Organization-ID', $this->orgA->id)
            ->getJson('/api/v1/customers');

        $list->assertStatus(200)
            ->assertJsonFragment(['name' => 'عميل المؤسسة أ'])
            ->assertJsonMissing(['name' => 'عميل المؤسسة ب']);

        // Owner A tries to view customerB directly by ID
        $showB = $this->withToken($tokenA)
            ->withHeader('X-Organization-ID', $this->orgA->id)
            ->getJson("/api/v1/customers/{$customerB->id}");

        $showB->assertStatus(404);
    }
}
