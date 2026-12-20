<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cj_cash_transactions', function (Blueprint $t) {
            $t->string('status', 15)->default('posted')->after('note');
            $t->unsignedBigInteger('sale_id')->nullable()->index()->after('status');
        });

        Schema::create('cj_sales', function (Blueprint $t) {
            $t->id();
            $t->string('invoice_number', 40)->unique();
            $t->date('sale_date');
            $t->string('payment_method', 20)->default('cash');
            $t->decimal('total', 14, 2);
            $t->decimal('discount', 14, 2)->default(0);
            $t->decimal('grand_total', 14, 2);
            $t->decimal('paid_amount', 14, 2);
            $t->decimal('change_amount', 14, 2)->default(0);
            $t->string('status', 15)->default('paid');
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('cj_sale_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->index();
            $t->foreignId('menu_id')->index();
            $t->unsignedInteger('qty');
            $t->decimal('unit_price', 12, 2);
            $t->decimal('unit_cost', 12, 2);
            $t->decimal('subtotal', 14, 2);
        });

        Schema::create('cj_profit_targets', function (Blueprint $t) {
            $t->id();
            $t->string('period', 7)->unique(); // YYYY-MM
            $t->decimal('target_profit', 14, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cj_profit_targets');
        Schema::dropIfExists('cj_sale_details');
        Schema::dropIfExists('cj_sales');
        Schema::table('cj_cash_transactions', function (Blueprint $t) {
            $t->dropColumn(['status', 'sale_id']);
        });
    }
};
