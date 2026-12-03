<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['key' => 'cash',           'name_ar' => 'نقد',              'name_en' => 'Cash',           'is_system' => true],
            ['key' => 'bank_transfer',  'name_ar' => 'تحويل بنكي',       'name_en' => 'Bank Transfer',  'is_system' => true],
            ['key' => 'mobile_wallet',  'name_ar' => 'محفظة إلكترونية', 'name_en' => 'Mobile Wallet',  'is_system' => true],
            ['key' => 'card',           'name_ar' => 'بطاقة بنكية',      'name_en' => 'Card',           'is_system' => true],
            ['key' => 'check',          'name_ar' => 'شيك',              'name_en' => 'Check',          'is_system' => false],
        ];

        foreach ($methods as $m) {
            PaymentMethod::updateOrCreate(['key' => $m['key']], $m);
        }

        $this->command->info('✅ Payment methods seeded.');
    }
}
