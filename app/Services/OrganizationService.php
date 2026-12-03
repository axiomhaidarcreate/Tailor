<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Branch;
use App\Models\MeasurementField;
use App\Models\MeasurementTemplate;
use App\Models\ModelRole;
use App\Models\OrderStatus;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationSetting;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationService
{
    public function __construct(private SubscriptionService $subscriptionService) {}

    /**
     * Provision a complete new organization with defaults, roles, statuses, and trial subscription.
     */
    public function createOrganization(User $owner, array $data): Organization
    {
        return DB::transaction(function () use ($owner, $data) {
            $slug = $this->generateUniqueSlug($data['name']);

            $org = Organization::create([
                'owner_id' => $owner->id,
                'name'     => $data['name'],
                'slug'     => $slug,
                'currency' => $data['currency'] ?? 'YER',
                'locale'   => $data['locale'] ?? 'ar',
                'timezone' => $data['timezone'] ?? 'Asia/Aden',
                'phone'    => $data['phone'] ?? null,
                'email'    => $data['email'] ?? $owner->email,
                'address'  => $data['address'] ?? null,
                'status'   => 'trial',
            ]);

            OrganizationMember::create([
                'organization_id' => $org->id,
                'user_id'         => $owner->id,
                'is_owner'        => true,
                'joined_at'       => now(),
            ]);

            OrganizationSetting::create([
                'organization_id' => $org->id,
                'currency'        => $org->currency,
                'locale'          => $org->locale,
                'timezone'        => $org->timezone,
            ]);

            $this->seedDefaultRoles($org, $owner);
            $this->seedDefaultOrderStatuses($org);
            $this->seedDefaultMeasurementTemplates($org);
            $this->seedDefaultShopAndAccount($org, $data);

            $trialPlan = !empty($data['plan_id'])
                ? (Plan::where('is_active', true)->find($data['plan_id']) ?? Plan::where('slug', 'free')->first())
                : (Plan::where('slug', 'free')->first() ?? Plan::where('is_active', true)->first());
            if ($trialPlan) {
                $this->subscriptionService->startTrial($org, $trialPlan);
            }

            return $org->fresh();
        });
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'org';
        $slug = $base;
        $i    = 1;

        while (Organization::withoutGlobalScopes()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function seedDefaultRoles(Organization $org, User $owner): void
    {
        $allNonPlatformPermissions = Permission::whereNotIn('name', [
            'subscriptions.manage',
            'subscriptions.approve_payment',
        ])->pluck('name')->all();

        $roleDefinitions = [
            'Organization Owner' => $allNonPlatformPermissions,
            'Shop Manager' => [
                'shops.view', 'shops.update', 'branches.view', 'branches.create', 'branches.update',
                'employees.view', 'employees.create', 'employees.update',
                'customers.view', 'customers.create', 'customers.update', 'customers.export',
                'measurements.view', 'measurements.create', 'measurements.update', 'measurements.manage_templates',
                'orders.view', 'orders.create', 'orders.update', 'orders.approve', 'orders.cancel', 'orders.assign_tailor', 'orders.print', 'orders.export',
                'production.view', 'production.assign', 'production.update_status', 'production.view_all',
                'services.view', 'services.create', 'services.update', 'services.manage_prices',
                'inventory.view', 'inventory.create', 'inventory.update', 'inventory.transfer',
                'reports.view', 'reports.production', 'reports.customers',
            ],
            'Accountant' => [
                'customers.view', 'orders.view', 'orders.export',
                'finance.view', 'finance.view_reports', 'finance.create_transaction',
                'finance.approve_transaction', 'finance.reverse_transaction', 'finance.manage_accounts', 'finance.export',
                'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete',
                'suppliers.view', 'suppliers.create', 'suppliers.update',
                'reports.view', 'reports.financial', 'reports.export',
            ],
            'Tailor' => [
                'customers.view', 'measurements.view', 'measurements.create', 'measurements.update',
                'orders.view', 'production.view', 'production.update_status',
            ],
            'Employee' => [
                'customers.view', 'customers.create', 'measurements.view', 'orders.view', 'orders.create',
            ],
            'Customer' => [
                'orders.view', 'measurements.view',
            ],
        ];

        $ownerRole = null;

        foreach ($roleDefinitions as $name => $perms) {
            $role = Role::create([
                'organization_id' => $org->id,
                'name'            => $name,
                'guard_name'      => 'web',
                'description'     => "Default {$name} role",
                'is_system'       => true,
            ]);
            $role->givePermissions($perms);

            if ($name === 'Organization Owner') {
                $ownerRole = $role;
            }
        }

        if ($ownerRole) {
            ModelRole::create([
                'role_id'         => $ownerRole->id,
                'model_type'      => User::class,
                'model_id'        => $owner->id,
                'organization_id' => $org->id,
            ]);
        }
    }

    private function seedDefaultOrderStatuses(Organization $org): void
    {
        $statuses = [
            ['key' => 'new',               'label_ar' => 'جديد',             'label_en' => 'New',                'color' => '#3B82F6', 'sort' => 1, 'terminal' => false, 'cancel' => false],
            ['key' => 'measurements',      'label_ar' => 'أخذ المقاسات',     'label_en' => 'Measurements',       'color' => '#8B5CF6', 'sort' => 2, 'terminal' => false, 'cancel' => false],
            ['key' => 'cutting',           'label_ar' => 'القص',             'label_en' => 'Cutting',            'color' => '#F59E0B', 'sort' => 3, 'terminal' => false, 'cancel' => false],
            ['key' => 'sewing',            'label_ar' => 'الخياطة',          'label_en' => 'Sewing',             'color' => '#F97316', 'sort' => 4, 'terminal' => false, 'cancel' => false],
            ['key' => 'finishing',         'label_ar' => 'التشطيب',          'label_en' => 'Finishing',          'color' => '#14B8A6', 'sort' => 5, 'terminal' => false, 'cancel' => false],
            ['key' => 'quality_check',     'label_ar' => 'فحص الجودة',       'label_en' => 'Quality Check',      'color' => '#6366F1', 'sort' => 6, 'terminal' => false, 'cancel' => false],
            ['key' => 'ready_for_delivery','label_ar' => 'جاهز للتسليم',     'label_en' => 'Ready for Delivery', 'color' => '#10B981', 'sort' => 7, 'terminal' => false, 'cancel' => false],
            ['key' => 'delivered',         'label_ar' => 'تم التسليم',       'label_en' => 'Delivered',          'color' => '#059669', 'sort' => 8, 'terminal' => true,  'cancel' => false],
            ['key' => 'cancelled',         'label_ar' => 'ملغي',             'label_en' => 'Cancelled',          'color' => '#EF4444', 'sort' => 9, 'terminal' => true,  'cancel' => true],
        ];

        foreach ($statuses as $s) {
            OrderStatus::withoutGlobalScopes()->create([
                'organization_id' => $org->id,
                'key'             => $s['key'],
                'label_ar'        => $s['label_ar'],
                'label_en'        => $s['label_en'],
                'color'           => $s['color'],
                'sort_order'      => $s['sort'],
                'is_terminal'     => $s['terminal'],
                'is_cancellation' => $s['cancel'],
                'is_active'       => true,
            ]);
        }
    }

    private function seedDefaultMeasurementTemplates(Organization $org): void
    {
        $thobe = MeasurementTemplate::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'name_ar'         => 'ثوب تقليدي',
            'name_en'         => 'Traditional Thobe',
            'garment_type'    => 'traditional',
            'unit'            => 'cm',
            'is_active'       => true,
            'sort_order'      => 1,
        ]);

        $thobeFields = [
            ['key' => 'length',    'ar' => 'الطول',         'en' => 'Length',         'req' => true],
            ['key' => 'shoulder',  'ar' => 'الكتف',         'en' => 'Shoulder',       'req' => true],
            ['key' => 'sleeve',    'ar' => 'الكم',          'en' => 'Sleeve',         'req' => true],
            ['key' => 'chest',     'ar' => 'الصدر',         'en' => 'Chest',          'req' => true],
            ['key' => 'waist',     'ar' => 'الخصر',         'en' => 'Waist',          'req' => false],
            ['key' => 'neck',      'ar' => 'الرقبة',        'en' => 'Neck',           'req' => true],
            ['key' => 'cuff',      'ar' => 'الكبك / المعصم','en' => 'Cuff',           'req' => false],
            ['key' => 'bottom',    'ar' => 'الخطوة / الذيل','en' => 'Bottom Width',   'req' => false],
        ];

        foreach ($thobeFields as $idx => $f) {
            MeasurementField::create([
                'template_id'    => $thobe->id,
                'field_key'      => $f['key'],
                'field_label_ar' => $f['ar'],
                'field_label_en' => $f['en'],
                'unit'           => 'cm',
                'sort_order'     => $idx + 1,
                'is_required'    => $f['req'],
            ]);
        }
    }

    private function seedDefaultShopAndAccount(Organization $org, array $data): void
    {
        $shop = Shop::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'name'            => $data['shop_name'] ?? $org->name,
            'phone'           => $org->phone,
            'address'         => $org->address,
            'is_active'       => true,
        ]);

        Branch::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'shop_id'         => $shop->id,
            'name'            => $data['branch_name'] ?? 'الفرع الرئيسي',
            'phone'           => $org->phone,
            'address'         => $org->address,
            'is_active'       => true,
        ]);

        Account::withoutGlobalScopes()->create([
            'organization_id' => $org->id,
            'name'            => 'الصندوق الرئيسي',
            'type'            => 'cash',
            'balance'         => 0,
            'opening_balance' => 0,
            'currency'        => $org->currency,
            'is_active'       => true,
        ]);
    }
}
