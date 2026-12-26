<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('recommendation_id')->nullable()->constrained('ai_recommendations')->nullOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->string('type', 20);
            $table->string('source', 20)->default('manual');
            $table->decimal('promo_price', 14, 2);
            $table->string('status', 20)->default('approved');
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->timestamps();

            $table->index(['restaurant_id', 'status', 'start_date', 'end_date'], 'promos_rest_status_dates_idx');
        });

        Schema::create('promotion_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('promotion_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('item_role', 20)->default('item');
            $table->timestamps();

            $table->unique(['promotion_id', 'product_id', 'item_role'], 'promo_details_promo_prod_role_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_details');
        Schema::dropIfExists('promotions');
    }
};
