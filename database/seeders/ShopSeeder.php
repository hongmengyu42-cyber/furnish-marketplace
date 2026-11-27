<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;

class ShopSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'owner_email' => 'owner@example.com',
                'legacy_owner_email' => null,
                'owner_name' => 'Shop Owner',
                'shop' => [
                    'name' => 'Furnish Phnom Penh Atelier',
                    'slug' => 'furnish-phnom-penh-atelier',
                    'description' => 'Handcrafted solid oak seating, linen lounge pieces, and bespoke living room cabinetry in Boeung Keng Kang 1.',
                    'email' => 'phnompenh@furnish.com',
                    'phone' => '+855 23 880 1200',
                    'address_line' => 'No. 142 Street 51 (Pasteur), Boeung Keng Kang 1',
                    'city' => 'Phnom Penh',
                    'state' => 'Phnom Penh',
                    'postal_code' => '120102',
                    'country' => 'Cambodia',
                    'latitude' => 11.5529000,
                    'longitude' => 104.9255000,
                    'pickup_enabled' => true,
                    'opening_hours' => 'Mon-Sat, 9:00 AM - 7:00 PM',
                    'delivery_zones' => 'Phnom Penh Metro, Takhmao & Nationwide Cambodia',
                    'is_verified' => true,
                    'is_active' => true,
                ],
            ],
            [
                'owner_email' => 'kampongcham@example.com',
                'legacy_owner_email' => 'bengaluru@example.com',
                'owner_name' => 'Sokha Chan',
                'shop' => [
                    'name' => 'Mekong Craft Kampong Cham',
                    'slug' => 'mekong-craft-kampong-cham',
                    'description' => 'Architectural dining tables, rattan-accented seating, and durable timber joinery along the Mekong riverfront.',
                    'email' => 'kampongcham@furnish.com',
                    'phone' => '+855 42 941 780',
                    'address_line' => 'No. 58 Preah Monivong Blvd, Veal Vong',
                    'city' => 'Kampong Cham',
                    'state' => 'Kampong Cham',
                    'postal_code' => '030401',
                    'country' => 'Cambodia',
                    'latitude' => 11.9934000,
                    'longitude' => 105.4635000,
                    'pickup_enabled' => true,
                    'opening_hours' => 'Tue-Sun, 9:30 AM - 6:30 PM',
                    'delivery_zones' => 'Kampong Cham, Prey Veng & Mekong Corridor',
                    'is_verified' => true,
                    'is_active' => true,
                ],
            ],
            [
                'owner_email' => 'siemreap@example.com',
                'legacy_owner_email' => 'delhi@example.com',
                'owner_name' => 'Dara Pich',
                'shop' => [
                    'name' => 'Angkor Timber & Loom Siem Reap',
                    'slug' => 'angkor-timber-loom-siem-reap',
                    'description' => 'Artisan teak dining tables, carved console cabinets, and natural woven textiles dispatched directly from our Siem Reap workshop.',
                    'email' => 'siemreap@furnish.com',
                    'phone' => '+855 63 963 440',
                    'address_line' => 'No. 24 Wat Bo Road, Sala Kamreuk',
                    'city' => 'Siem Reap',
                    'state' => 'Siem Reap',
                    'postal_code' => '171204',
                    'country' => 'Cambodia',
                    'latitude' => 13.3633000,
                    'longitude' => 103.8564000,
                    'pickup_enabled' => false,
                    'opening_hours' => 'Mon-Fri, 8:30 AM - 5:30 PM (Workshop Dispatch Only)',
                    'delivery_zones' => 'Siem Reap, Battambang, Banteay Meanchey & Nationwide',
                    'is_verified' => true,
                    'is_active' => true,
                ],
            ],
        ];

        $seededShops = [];
        foreach ($locations as $entry) {
            $owner = User::where('email', $entry['owner_email'])->first();

            if (! $owner && ! empty($entry['legacy_owner_email'])) {
                $owner = User::where('email', $entry['legacy_owner_email'])->first();
            }

            if ($owner) {
                $owner->update([
                    'email' => $entry['owner_email'],
                    'name' => $entry['owner_name'],
                    'role' => User::ROLE_SHOP_OWNER,
                ]);
            } else {
                $owner = User::create([
                    'email' => $entry['owner_email'],
                    'name' => $entry['owner_name'],
                    'password' => 'password',
                    'role' => User::ROLE_SHOP_OWNER,
                ]);
            }

            if ($owner->email_verified_at === null) {
                $owner->forceFill(['email_verified_at' => now()])->save();
            }

            $seededShops[] = Shop::updateOrCreate(
                ['user_id' => $owner->id],
                $entry['shop']
            );
        }

        // Backfill any unowned products across seeded shops deterministically so storefronts & maps stay populated.
        if (! empty($seededShops)) {
            $unownedProducts = Product::whereNull('shop_id')->orderBy('id')->get();
            foreach ($unownedProducts as $index => $product) {
                $targetShop = $seededShops[$index % count($seededShops)];
                $product->update(['shop_id' => $targetShop->id]);
            }
        }
    }
}
