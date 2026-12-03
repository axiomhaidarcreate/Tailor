<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => env('SUPER_ADMIN_EMAIL', 'admin@tailorcloud.app')],
            [
                'name'           => env('SUPER_ADMIN_NAME', 'Super Admin'),
                'password'       => Hash::make(env('SUPER_ADMIN_PASSWORD', 'Admin@123456')),
                'is_super_admin' => true,
                'is_active'      => true,
                'locale'         => 'ar',
                'timezone'       => 'Asia/Aden',
                'email_verified_at' => now(),
            ]
        );

        $this->command->info("✅ Super Admin: {$admin->email}");
    }
}
