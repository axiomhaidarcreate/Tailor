<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Organization;
use App\Models\Shop;
use App\Models\User;
use App\Services\OrganizationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_owner_can_create_order_and_transition_status(): void
    {
        $owner = User::factory()->create(['email' => 'orderowner@test.com']);
        $org   = app(OrganizationService::class)->createOrganization($owner, ['name' => 'Order Org']);

        $shop   = Shop::where('organization_id', $org->id)->firstOrFail();
        $branch = Branch::where('shop_id', $shop->id)->firstOrFail();

        $customer = Customer::create([
            'organization_id' => $org->id,
            'name'            => 'خالد العميل',
            'phone'           => '777000111',
        ]);

        $token = $owner->createToken('test')->plainTextToken;

        // Create Order
        $createResp = $this->withToken($token)
            ->withHeader('X-Organization-ID', $org->id)
            ->postJson('/api/v1/orders', [
                'customer_id'  => $customer->id,
                'shop_id'      => $shop->id,
                'branch_id'    => $branch->id,
                'advance_paid' => 5000,
                'items'        => [
                    [
                        'description' => 'ثوب صيفي فاخر',
                        'quantity'    => 2,
                        'unit_price'  => 12000,
                    ],
                ],
            ]);

        $createResp->assertStatus(201);
        $orderId = $createResp->json('order.id');
        $this->assertEquals('24000.00', $createResp->json('order.total_amount'));

        // Transition status
        $statusResp = $this->withToken($token)
            ->withHeader('X-Organization-ID', $org->id)
            ->postJson("/api/v1/orders/{$orderId}/status", [
                'status' => 'cutting',
                'notes'  => 'بدأ القص',
            ]);

        $statusResp->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'id'             => $orderId,
            'current_status' => 'cutting',
        ]);
        $this->assertDatabaseHas('order_status_history', [
            'order_id'  => $orderId,
            'to_status' => 'cutting',
        ]);
    }
}
