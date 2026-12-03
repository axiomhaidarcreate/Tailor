<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanDuration;
use App\Models\PlanFeature;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name'                 => 'مجاني',
                'slug'                 => 'free',
                'description'          => 'للمحلات الصغيرة والتجربة',
                'price'                => 0,
                'currency'             => 'YER',
                'max_shops'            => 1,
                'max_branches'         => 1,
                'max_employees'        => 3,
                'storage_limit_mb'     => 200,
                'max_orders_per_month' => 50,
                'trial_days'           => 14,
                'grace_period_days'    => 3,
                'is_active'            => true,
                'is_featured'          => false,
                'sort_order'           => 1,
                'durations'            => [],  // free plan has no durations
                'features'             => [
                    'has_reports'      => 'false',
                    'has_api_access'   => 'false',
                    'has_export'       => 'false',
                    'has_whatsapp'     => 'false',
                ],
            ],
            [
                'name'                 => 'أساسي',
                'slug'                 => 'basic',
                'description'          => 'للمحلات المتوسطة',
                'price'                => 15000,
                'currency'             => 'YER',
                'max_shops'            => 1,
                'max_branches'         => 3,
                'max_employees'        => 10,
                'storage_limit_mb'     => 1024,
                'max_orders_per_month' => null,
                'trial_days'           => 14,
                'grace_period_days'    => 7,
                'is_active'            => true,
                'is_featured'          => false,
                'sort_order'           => 2,
                'durations'            => [
                    ['days' => 30,  'label_ar' => 'شهر واحد',    'label_en' => '1 Month',    'price' => 15000, 'discount' => 0],
                    ['days' => 90,  'label_ar' => 'ثلاثة أشهر',  'label_en' => '3 Months',   'price' => 40000, 'discount' => 11],
                    ['days' => 180, 'label_ar' => 'ستة أشهر',    'label_en' => '6 Months',   'price' => 75000, 'discount' => 17],
                    ['days' => 365, 'label_ar' => 'سنة كاملة',   'label_en' => '1 Year',     'price' => 140000,'discount' => 22],
                ],
                'features'             => [
                    'has_reports'      => 'true',
                    'has_api_access'   => 'false',
                    'has_export'       => 'true',
                    'has_whatsapp'     => 'false',
                ],
            ],
            [
                'name'                 => 'احترافي',
                'slug'                 => 'professional',
                'description'          => 'للمحلات الكبيرة والمتعددة الفروع',
                'price'                => 35000,
                'currency'             => 'YER',
                'max_shops'            => 5,
                'max_branches'         => 15,
                'max_employees'        => 50,
                'storage_limit_mb'     => 5120,
                'max_orders_per_month' => null,
                'trial_days'           => 14,
                'grace_period_days'    => 10,
                'is_active'            => true,
                'is_featured'          => true,
                'sort_order'           => 3,
                'durations'            => [
                    ['days' => 30,  'label_ar' => 'شهر واحد',    'label_en' => '1 Month',    'price' => 35000, 'discount' => 0],
                    ['days' => 90,  'label_ar' => 'ثلاثة أشهر',  'label_en' => '3 Months',   'price' => 90000, 'discount' => 14],
                    ['days' => 180, 'label_ar' => 'ستة أشهر',    'label_en' => '6 Months',   'price' => 170000,'discount' => 19],
                    ['days' => 365, 'label_ar' => 'سنة كاملة',   'label_en' => '1 Year',     'price' => 320000,'discount' => 24],
                ],
                'features'             => [
                    'has_reports'      => 'true',
                    'has_api_access'   => 'true',
                    'has_export'       => 'true',
                    'has_whatsapp'     => 'true',
                ],
            ],
            [
                'name'                 => 'مؤسسي',
                'slug'                 => 'enterprise',
                'description'          => 'للشركات الكبيرة — غير محدود',
                'price'                => 0,
                'currency'             => 'YER',
                'max_shops'            => 999,
                'max_branches'         => 999,
                'max_employees'        => 999,
                'storage_limit_mb'     => 102400,
                'max_orders_per_month' => null,
                'trial_days'           => 30,
                'grace_period_days'    => 14,
                'is_active'            => true,
                'is_featured'          => false,
                'sort_order'           => 4,
                'durations'            => [
                    ['days' => 365, 'label_ar' => 'سنة كاملة',   'label_en' => '1 Year',     'price' => 800000,'discount' => 0],
                ],
                'features'             => [
                    'has_reports'      => 'true',
                    'has_api_access'   => 'true',
                    'has_export'       => 'true',
                    'has_whatsapp'     => 'true',
                    'has_dedicated_support' => 'true',
                ],
            ],
        ];

        foreach ($plans as $planData) {
            $durations = $planData['durations'];
            $features  = $planData['features'];
            unset($planData['durations'], $planData['features']);

            $plan = Plan::updateOrCreate(['slug' => $planData['slug']], $planData);

            foreach ($durations as $d) {
                PlanDuration::updateOrCreate(
                    ['plan_id' => $plan->id, 'duration_days' => $d['days']],
                    [
                        'label_ar'         => $d['label_ar'],
                        'label_en'         => $d['label_en'],
                        'price'            => $d['price'],
                        'discount_percent' => $d['discount'],
                        'is_active'        => true,
                    ]
                );
            }

            foreach ($features as $key => $value) {
                PlanFeature::updateOrCreate(
                    ['plan_id' => $plan->id, 'feature_key' => $key],
                    ['feature_value' => $value]
                );
            }
        }

        $this->command->info('✅ 4 plans seeded with durations and features.');
    }
}
