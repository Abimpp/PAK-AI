<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();

            $table->unique(['restaurant_id', 'name']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->decimal('selling_price', 14, 2);
            $table->decimal('packaging_cost', 12, 2)->default(0);
            $table->unsignedInteger('batch_portions')->default(1);
            $table->decimal('labor_cost', 12, 2)->default(0);
            $table->decimal('overhead_cost', 12, 2)->default(0);
            $table->decimal('fixed_cost_monthly', 14, 2)->default(0);
            $table->decimal('target_margin', 5, 4)->default(0.3000);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['restaurant_id', 'is_active']);
            $table->index(['restaurant_id', 'category_id']);
        });

        Schema::create('ingredients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('brand', 80)->nullable();
            $table->string('unit', 20)->default('gram');
            $table->decimal('stock', 14, 3)->default(0);
            $table->decimal('minimum_stock', 14, 3)->default(0);
            $table->decimal('current_price', 14, 4)->default(0);
            $table->decimal('waste_rate', 5, 4)->default(0);
            $table->decimal('quality_score', 4, 2)->default(7.00);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['restaurant_id', 'name']);
            $table->index(['restaurant_id', 'stock']);
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->timestamps();

            $table->unique(['product_id', 'ingredient_id']);
        });

        Schema::create('ingredient_price_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('old_price', 14, 4)->nullable();
            $table->decimal('price', 14, 4);
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['ingredient_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredient_price_histories');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('ingredients');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
