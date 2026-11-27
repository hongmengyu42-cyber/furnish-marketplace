<?php

namespace Database\Factories;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shop>
 */
class ShopFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' Interiors';
        $city = fake()->randomElement(['Phnom Penh', 'Kampong Cham', 'Siem Reap']);

        return [
            'user_id' => User::factory()->shopOwner(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(14),
            'email' => fake()->unique()->companyEmail(),
            'phone' => '+855 23 '.fake()->numerify('### ###'),
            'address_line' => fake()->streetAddress(),
            'city' => $city,
            'state' => $city,
            'postal_code' => fake()->numerify('12####'),
            'country' => 'Cambodia',
            'latitude' => fake()->latitude(11.3, 13.5),
            'longitude' => fake()->longitude(103.7, 105.6),
            'pickup_enabled' => true,
            'opening_hours' => 'Mon-Sat, 9:00 AM - 7:00 PM',
            'delivery_zones' => $city.' Metro & Nationwide Cambodia Freight',
            'is_verified' => true,
            'is_active' => true,
        ];
    }

    public function pendingVerification(): static
    {
        return $this->state(fn () => [
            'is_verified' => false,
        ]);
    }
}
