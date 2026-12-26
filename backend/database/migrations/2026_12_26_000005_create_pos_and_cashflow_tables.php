<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('cashier_id')->constrained('users')->restrictOnDelete();
            $table->string('invoice_number', 40)->unique();
            $table->decimal('total', 14, 2);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2);
            $table->string('payment_method', 20)->default('cash');
            $table->decimal('paid_amount', 14, 2);
            $table->decimal('change_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('paid');
            $table->text('note')->nullable();
            $table->timestamp('transaction_date');
            $table->timestamps();

            $table->index(['restaurant_id', 'status', 'transaction_date'], 'sales_rest_status_date_idx');
        });

        Schema::create('sale_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('promotion_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 14, 2);
            $table->decimal('unit_cost', 14, 2);
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();

            $table->index(['sale_id', 'product_id']);
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('sale_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('type', 10);
            $table->string('category', 40);
            $table->text('description')->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('status', 20)->default('posted');
            $table->timestamp('transaction_date');
            $table->timestamps();

            $table->index(['restaurant_id', 'status', 'type', 'transaction_date'], 'cash_tx_rest_status_type_date_idx');
            $table->index(['restaurant_id', 'category']);
        });

        Schema::create('purchase_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cash_transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('ingredient_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 4);
            $table->timestamps();

            $table->index(['cash_transaction_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_details');
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('sale_details');
        Schema::dropIfExists('sales');
    }
};
