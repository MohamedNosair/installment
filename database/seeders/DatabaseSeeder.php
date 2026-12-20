<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Admin user
        User::create([
            'name' => 'مدير النظام',
            'email' => 'admin@admin.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Test workshop
        User::create([
            'name' => 'أحمد محمد',
            'email' => 'workshop@test.com',
            'password' => Hash::make('password'),
            'role' => 'workshop',
            'shop_name' => 'ورشة النور',
            'phone' => '01012345678',
            'address' => 'القاهرة - مدينة نصر',
            'is_active' => true,
            'subscription_ends_at' => now()->addDays(30),
            'email_verified_at' => now(),
        ]);

        // Subscription plans
        SubscriptionPlan::create([
            'name' => 'شهري',
            'price' => 99.00,
            'duration_days' => 30,
            'description' => 'اشتراك شهري - 30 يوم',
            'is_active' => true,
        ]);

        SubscriptionPlan::create([
            'name' => 'ربع سنوي',
            'price' => 249.00,
            'duration_days' => 90,
            'description' => 'اشتراك 3 شهور - وفّر 15%',
            'is_active' => true,
        ]);

        SubscriptionPlan::create([
            'name' => 'سنوي',
            'price' => 799.00,
            'duration_days' => 365,
            'description' => 'اشتراك سنوي - وفّر 33%',
            'is_active' => true,
        ]);
    }
}
