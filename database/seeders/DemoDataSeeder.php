<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\InventoryItem;
use App\Models\MeasurementTemplate;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Role;
use App\Models\Service;
use App\Models\Shop;
use App\Models\User;
use App\Services\MeasurementService;
use App\Services\OrderService;
use App\Services\OrganizationService;
use App\Services\RbacService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $orgService         = app(OrganizationService::class);
        $rbacService        = app(RbacService::class);
        $measurementService = app(MeasurementService::class);
        $orderService       = app(OrderService::class);

        // 1. Organization Owner
        $owner = User::firstOrCreate(
            ['email' => 'owner@demo.test'],
            [
                'name'              => 'عبدالله المالك (صاحب المحل)',
                'password'          => Hash::make('12345678'),
                'is_active'         => true,
                'locale'            => 'ar',
                'timezone'          => 'Asia/Aden',
                'email_verified_at' => now(),
            ]
        );

        $org = Organization::withoutGlobalScopes()->where('slug', 'alanaqa-demo')->first();
        if (! $org) {
            $org = $orgService->createOrganization($owner, [
                'name'     => 'خياطة الأناقة الحديثة (تجريبي)',
                'slug'     => 'alanaqa-demo',
                'currency' => 'YER',
                'phone'    => '777123456',
            ]);
        }

        $shop   = Shop::withoutGlobalScopes()->where('organization_id', $org->id)->first();
        $branch = Branch::withoutGlobalScopes()->where('shop_id', $shop->id)->first();

        // 2. Demo Staff Accounts
        $staffDefinitions = [
            [
                'email'     => 'manager@demo.test',
                'name'      => 'محمد المدير (مدير المحل)',
                'role_name' => 'Shop Manager',
                'job_title' => 'مدير المحل',
                'number'    => 'EMP-0001',
            ],
            [
                'email'     => 'tailor1@demo.test',
                'name'      => 'أحمد الخياط',
                'role_name' => 'Tailor',
                'job_title' => 'خياط أول',
                'number'    => 'EMP-0002',
            ],
            [
                'email'     => 'tailor2@demo.test',
                'name'      => 'سالم الخياط',
                'role_name' => 'Tailor',
                'job_title' => 'خياط بدلات',
                'number'    => 'EMP-0003',
            ],
            [
                'email'     => 'accountant@demo.test',
                'name'      => 'ياسر المحاسب',
                'role_name' => 'Accountant',
                'job_title' => 'محاسب',
                'number'    => 'EMP-0004',
            ],
        ];

        $staffUsers = [];
        foreach ($staffDefinitions as $def) {
            $user = User::firstOrCreate(
                ['email' => $def['email']],
                [
                    'name'              => $def['name'],
                    'password'          => Hash::make('12345678'),
                    'is_active'         => true,
                    'locale'            => 'ar',
                    'timezone'          => 'Asia/Aden',
                    'email_verified_at' => now(),
                ]
            );

            OrganizationMember::firstOrCreate(
                ['organization_id' => $org->id, 'user_id' => $user->id],
                ['is_owner' => false, 'joined_at' => now()]
            );

            Employee::withoutGlobalScopes()->firstOrCreate(
                ['organization_id' => $org->id, 'user_id' => $user->id],
                [
                    'shop_id'         => $shop->id,
                    'branch_id'       => $branch->id,
                    'employee_number' => $def['number'],
                    'job_title'       => $def['job_title'],
                    'currency'        => $org->currency,
                    'hire_date'       => now()->toDateString(),
                    'status'          => 'active',
                ]
            );

            $role = Role::where('organization_id', $org->id)
                ->where('name', $def['role_name'])
                ->first();
            if ($role) {
                $rbacService->assignRoleToUser($owner, $user, $role, $org, $shop->id, $branch->id);
            }

            $staffUsers[$def['email']] = $user;
        }

        $tailor1 = $staffUsers['tailor1@demo.test'];
        $tailor2 = $staffUsers['tailor2@demo.test'];

        // 3. Services
        $servicesData = [
            ['name_ar' => 'تفصيل ثوب رجالي', 'name_en' => 'Men Thobe Tailoring', 'base_price' => 15000],
            ['name_ar' => 'تفصيل بدلة رسمية', 'name_en' => 'Formal Suit Tailoring', 'base_price' => 45000],
            ['name_ar' => 'تعديل وتقصير', 'name_en' => 'Alteration', 'base_price' => 3000],
        ];
        $services = [];
        foreach ($servicesData as $sd) {
            $services[] = Service::withoutGlobalScopes()->firstOrCreate(
                ['organization_id' => $org->id, 'name_ar' => $sd['name_ar']],
                [
                    'name_en'    => $sd['name_en'],
                    'category'   => 'tailoring',
                    'base_price' => $sd['base_price'],
                    'currency'   => $org->currency,
                    'is_active'  => true,
                ]
            );
        }

        // 4. Customers + Measurements + Orders (only if org has no customers yet)
        if (Customer::withoutGlobalScopes()->where('organization_id', $org->id)->count() === 0) {
            $template = MeasurementTemplate::withoutGlobalScopes()
                ->with('fields')
                ->where('organization_id', $org->id)
                ->first();

            $customersData = [
                ['name' => 'خالد علي السقاف', 'phone' => '771112233', 'gender' => 'male'],
                ['name' => 'فهد ناصر العولقي', 'phone' => '772223344', 'gender' => 'male'],
                ['name' => 'طارق سعيد باوزير', 'phone' => '773334455', 'gender' => 'male'],
            ];

            $createdCustomers = [];
            $createdMeasurements = [];
            foreach ($customersData as $idx => $cd) {
                $cust = Customer::create([
                    'organization_id' => $org->id,
                    'shop_id'         => $shop->id,
                    'name'            => $cd['name'],
                    'phone'           => $cd['phone'],
                    'gender'          => $cd['gender'],
                    'currency'        => $org->currency,
                ]);
                $createdCustomers[] = $cust;

                if ($template && $template->fields->isNotEmpty()) {
                    $vals = [];
                    foreach ($template->fields as $fIdx => $field) {
                        $vals[$field->id] = 40 + ($idx * 2) + ($fIdx * 5);
                    }
                    $createdMeasurements[] = $measurementService->recordMeasurement(
                        $org,
                        $cust,
                        $template,
                        $owner,
                        $vals,
                        'قياس رئيسي',
                        'قماش صيفي'
                    );
                }
            }

            // Order 1 -> Assigned to Tailor 1 (pending task)
            $orderService->createOrder($org, $owner, [
                'customer_id'            => $createdCustomers[0]->id,
                'shop_id'                => $shop->id,
                'branch_id'              => $branch->id,
                'assigned_tailor_id'     => $tailor1->id,
                'expected_delivery_date' => now()->addDays(4)->toDateString(),
                'advance_paid'           => 10000,
                'notes'                  => 'ياقة وسط + كبك',
                'items'                  => [[
                    'description'             => 'تفصيل ثوب قطني أبيض',
                    'quantity'                => 2,
                    'unit_price'              => 15000,
                    'customer_measurement_id' => $createdMeasurements[0]->id ?? null,
                    'services'                => [['service_id' => $services[0]->id, 'price' => 15000]],
                ]],
            ]);

            // Order 2 -> Assigned to Tailor 2 (cutting status)
            $order2 = $orderService->createOrder($org, $owner, [
                'customer_id'            => $createdCustomers[1]->id,
                'shop_id'                => $shop->id,
                'branch_id'              => $branch->id,
                'assigned_tailor_id'     => $tailor2->id,
                'expected_delivery_date' => now()->addDays(7)->toDateString(),
                'advance_paid'           => 20000,
                'notes'                  => 'بدلة كحلي رسمية',
                'items'                  => [[
                    'description'             => 'بدلة رسمية كاملة',
                    'quantity'                => 1,
                    'unit_price'              => 45000,
                    'customer_measurement_id' => $createdMeasurements[1]->id ?? null,
                    'services'                => [['service_id' => $services[1]->id, 'price' => 45000]],
                ]],
            ]);
            $orderService->transitionStatus($order2, $owner, 'cutting', 'تم استلام القماش وبدأ القص');
        }

        // 5. Inventory Items
        $invItems = [
            ['name' => 'قماش تترون ياباني أبيض', 'sku' => 'FAB-001', 'unit' => 'متر', 'quantity' => 120, 'min_quantity' => 20, 'unit_cost' => 2500],
            ['name' => 'قماش صوف إيطالي كحلي', 'sku' => 'FAB-002', 'unit' => 'متر', 'quantity' => 45, 'min_quantity' => 10, 'unit_cost' => 8000],
            ['name' => 'أزرار فاخرة (علبة)', 'sku' => 'ACC-001', 'unit' => 'علبة', 'quantity' => 8, 'min_quantity' => 10, 'unit_cost' => 1500],
        ];
        foreach ($invItems as $item) {
            InventoryItem::withoutGlobalScopes()->firstOrCreate(
                ['organization_id' => $org->id, 'sku' => $item['sku']],
                array_merge($item, [
                    'organization_id' => $org->id,
                    'branch_id'       => $branch->id,
                    'category'        => 'fabric',
                    'currency'        => $org->currency,
                ])
            );
        }

        $this->command?->info('✅ DemoDataSeeder completed successfully!');
    }
}
