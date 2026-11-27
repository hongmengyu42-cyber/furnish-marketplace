<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('role');
            $table->string('shipping_address')->nullable()->after('phone');
            $table->string('shipping_city', 100)->nullable()->after('shipping_address');
            $table->string('shipping_postal_code', 30)->nullable()->after('shipping_city');
            $table->string('shipping_country', 100)->nullable()->after('shipping_postal_code');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'shipping_address',
                'shipping_city',
                'shipping_postal_code',
                'shipping_country',
            ]);
        });
    }
};
