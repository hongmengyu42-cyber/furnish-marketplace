<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete();
            $table->string('shop_name');
            $table->string('shipping_method', 30)->default('standard');
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->string('pickup_address_snapshot')->nullable();
            $table->string('pickup_hours_snapshot', 160)->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->string('carrier', 80)->nullable();
            $table->string('tracking_number', 120)->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('shop_order_id')->nullable()->after('shop_id')->constrained('shop_orders')->nullOnDelete();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40)->default('stripe');
            $table->string('event_id')->unique();
            $table->string('type', 100);
            $table->timestamp('processed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shop_order_id');
        });

        Schema::dropIfExists('shop_orders');
    }
};
