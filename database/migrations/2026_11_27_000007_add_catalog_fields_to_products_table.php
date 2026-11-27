<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('sku', 64)->nullable()->unique()->after('name');
            $table->decimal('compare_at_price', 8, 2)->nullable()->after('price');
            $table->unsignedInteger('stock')->default(10)->after('compare_at_price');
            $table->string('color', 50)->nullable()->index()->after('stock');
            $table->string('material', 100)->nullable()->after('color');
            $table->string('dimensions', 100)->nullable()->after('material');
            $table->boolean('is_featured')->default(false)->index()->after('image_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropUnique(['sku']);
            $table->dropIndex(['color']);
            $table->dropIndex(['is_featured']);
            $table->dropColumn([
                'sku',
                'compare_at_price',
                'stock',
                'color',
                'material',
                'dimensions',
                'is_featured',
            ]);
        });
    }
};
