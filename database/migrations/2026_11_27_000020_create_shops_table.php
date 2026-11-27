<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('address_line');
            $table->string('city', 100)->index();
            $table->string('state', 100)->nullable();
            $table->string('postal_code', 30)->nullable();
            $table->string('country', 100)->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('pickup_enabled')->default(true);
            $table->string('opening_hours', 160)->nullable();
            $table->string('delivery_zones')->nullable();
            $table->boolean('is_verified')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('category_id')->constrained('shops')->nullOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('pickup_shop_id')->nullable()->after('shipping_method')->constrained('shops')->nullOnDelete();
            $table->string('pickup_address_snapshot')->nullable()->after('pickup_shop_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('product_id')->constrained('shops')->nullOnDelete();
            $table->string('shop_name')->nullable()->after('product_name');
            $table->string('pickup_location_snapshot')->nullable()->after('variant_label');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shop_id');
            $table->dropColumn(['shop_name', 'pickup_location_snapshot']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pickup_shop_id');
            $table->dropColumn('pickup_address_snapshot');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shop_id');
        });

        Schema::dropIfExists('shops');
    }
};
