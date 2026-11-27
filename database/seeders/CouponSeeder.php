<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'WELCOME10',
                'type' => Coupon::TYPE_PERCENT,
                'value' => 10.00,
                'min_order_amount' => null,
                'max_uses' => null,
                'is_active' => true,
            ],
            [
                'code' => 'SAVE20',
                'type' => Coupon::TYPE_FIXED,
                'value' => 20.00,
                'min_order_amount' => 150.00,
                'max_uses' => 100,
                'is_active' => true,
            ],
        ];

        foreach ($coupons as $coupon) {
            Coupon::updateOrCreate(
                ['code' => $coupon['code']],
                $coupon
            );
        }
    }
}
