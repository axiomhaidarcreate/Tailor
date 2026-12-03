<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\PlanDuration;
use App\Models\User;
use App\Services\OrganizationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_organization_can_request_subscription_and_super_admin_can_approve(): void
    {
        Storage::fake('private');

        $owner = User::factory()->create(['email' => 'subowner@test.com']);
        $org   = app(OrganizationService::class)->createOrganization($owner, ['name' => 'Sub Org']);

        $plan     = Plan::where('slug', 'professional')->firstOrFail();
        $duration = PlanDuration::where('plan_id', $plan->id)->firstOrFail();

        $ownerToken = $owner->createToken('test')->plainTextToken;

        // 1. Owner subscribes to plan
        $subResp = $this->withToken($ownerToken)
            ->withHeader('X-Organization-ID', $org->id)
            ->postJson('/api/v1/subscriptions/subscribe', [
                'plan_duration_id' => $duration->id,
                'payment_method'   => 'bank_transfer',
                'reference_number' => 'TXN-998877',
            ]);

        $subResp->assertStatus(201);
        $paymentId = $subResp->json('payment.id');

        // 2. Owner uploads payment proof
        $proofResp = $this->withToken($ownerToken)
            ->withHeader('X-Organization-ID', $org->id)
            ->postJson('/api/v1/subscriptions/payment-proof', [
                'subscription_payment_id' => $paymentId,
                'proof'                   => UploadedFile::fake()->image('receipt.jpg'),
            ]);

        $proofResp->assertStatus(201);

        // 3. Super Admin approves payment
        $superAdmin = User::where('is_super_admin', true)->firstOrFail();

        $approveResp = $this->actingAs($superAdmin, 'sanctum')
            ->postJson("/api/v1/admin/subscriptions/payments/{$paymentId}/approve");

        $approveResp->assertStatus(200);

        $this->assertDatabaseHas('subscription_payments', [
            'id'     => $paymentId,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('subscriptions', [
            'organization_id' => $org->id,
            'plan_id'         => $plan->id,
            'status'          => 'active',
        ]);
    }
}
