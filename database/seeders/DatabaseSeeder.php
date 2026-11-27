<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            ['email' => 'admin@example.com', 'name' => 'Admin User', 'role' => User::ROLE_ADMIN],
            ['email' => 'owner@example.com', 'name' => 'Shop Owner', 'role' => User::ROLE_SHOP_OWNER],
            ['email' => 'test@example.com', 'name' => 'Test User', 'role' => User::ROLE_CUSTOMER],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'role' => $account['role'],
                ]
            );

            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }

        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
            ShopSeeder::class,
            CouponSeeder::class,
        ]);
    }
}
