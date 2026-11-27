<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->decimal('commission_rate_override', 5, 2)->nullable()->after('delivery_zones');
            $table->decimal('standard_shipping_fee', 10, 2)->default(10.00)->after('commission_rate_override');
            $table->decimal('free_shipping_threshold', 10, 2)->default(150.00)->after('standard_shipping_fee');
            $table->decimal('express_shipping_fee', 10, 2)->default(25.00)->after('free_shipping_fee');
            $table->decimal('interprovince_surcharge', 10, 2)->default(0.00)->after('express_shipping_fee');
        });

        Schema::create('shop_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->decimal('gross_amount', 10, 2);
            $table->decimal('platform_fee_amount', 10, 2);
            $table->decimal('net_amount', 10, 2);
            $table->string('status', 30)->default('paid')->index();
            $table->string('payout_method', 60)->default('bank_transfer');
            $table->string('payout_reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::table('shop_orders', function (Blueprint $table) {
            $table->decimal('platform_fee_rate', 5, 2)->default(10.00)->after('discount_amount');
            $table->decimal('platform_fee_amount', 10, 2)->default(0.00)->after('platform_fee_rate');
            $table->decimal('net_payout_amount', 10, 2)->default(0.00)->after('platform_fee_amount');
            $table->string('payout_status', 30)->default('unpaid')->index()->after('net_payout_amount');
            $table->foreignId('shop_payout_id')->nullable()->after('payout_status')->constrained('shop_payouts')->nullOnDelete();
        });

        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->string('unsubscribe_token', 64)->nullable()->unique()->after('subscribed_at');
            $table->timestamp('unsubscribed_at')->nullable()->after('unsubscribe_token');
        });
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->dropColumn(['unsubscribe_token', 'unsubscribed_at']);
        });

        Schema::table('shop_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shop_payout_id');
            $table->dropColumn(['platform_fee_rate', 'platform_fee_amount', 'net_payout_amount', 'payout_status']);
        });

        Schema::dropIfExists('shop_payouts');

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn([
                'commission_rate_override',
                'standard_shipping_fee',
                'free_shipping_threshold',
                'express_shipping_fee',
                'interprovince_surcharge',
            ]);
        });
    }
};
