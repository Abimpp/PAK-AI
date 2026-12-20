<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cj_ingredients', function (Blueprint $t) {
            $t->decimal('waste_rate', 5, 4)->default(0)->after('unit_price');
            $t->decimal('quality_score', 4, 2)->default(7.00)->after('waste_rate');
        });

        Schema::table('cj_menus', function (Blueprint $t) {
            $t->unsignedInteger('batch_portions')->default(1)->after('packaging');
            $t->unsignedInteger('labor_cost')->default(0)->after('batch_portions');
            $t->unsignedInteger('overhead_cost')->default(0)->after('labor_cost');
            $t->unsignedInteger('fixed_cost_monthly')->default(0)->after('overhead_cost');
        });

        Schema::create('cj_cash_transactions', function (Blueprint $t) {
            $t->id();
            $t->date('tx_date');
            $t->string('type', 10); // in, out
            $t->string('category', 30);
            $t->decimal('amount', 14, 2);
            $t->string('note', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('cj_bundles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_a_id');
            $t->foreignId('menu_b_id');
            $t->decimal('min_margin', 4, 2)->default(0.30);
            $t->decimal('desired_discount', 5, 4)->default(0.10);
            $t->unsignedInteger('bundle_price');
            $t->decimal('bundle_hpp', 12, 2);
            $t->decimal('margin', 6, 4);
            $t->unsignedInteger('shared_orders')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cj_bundles');
        Schema::dropIfExists('cj_cash_transactions');
        Schema::table('cj_menus', function (Blueprint $t) {
            $t->dropColumn(['batch_portions', 'labor_cost', 'overhead_cost', 'fixed_cost_monthly']);
        });
        Schema::table('cj_ingredients', function (Blueprint $t) {
            $t->dropColumn(['waste_rate', 'quality_score']);
        });
    }
};
