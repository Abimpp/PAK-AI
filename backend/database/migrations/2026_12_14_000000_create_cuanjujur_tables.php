<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cj_ingredients', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('unit', 10);
            $t->decimal('unit_price', 12, 2); $t->timestamps();
        });
        Schema::create('cj_price_history', function (Blueprint $t) {
            $t->id(); $t->foreignId('ingredient_id');
            $t->decimal('old_price', 12, 2); $t->decimal('new_price', 12, 2); $t->timestamps();
        });
        Schema::create('cj_menus', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->unsignedInteger('price');
            $t->unsignedInteger('packaging')->default(0);
            $t->decimal('target_margin', 4, 2)->default(0.30); $t->timestamps();
        });
        Schema::create('cj_recipe_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('menu_id'); $t->foreignId('ingredient_id');
            $t->decimal('qty', 10, 2);
        });
        // Hanya pengganti yang sudah disetujui pemilik
        Schema::create('cj_alternatives', function (Blueprint $t) {
            $t->id(); $t->foreignId('ingredient_id'); $t->foreignId('substitute_id');
        });
        Schema::create('cj_proposals', function (Blueprint $t) {
            $t->id(); $t->foreignId('menu_id'); $t->string('type', 20);
            $t->json('payload'); $t->text('reason');
            $t->decimal('cost_snapshot', 12, 2);
            $t->decimal('margin_before', 6, 4); $t->decimal('margin_after', 6, 4);
            $t->string('status', 20)->default('pending'); $t->timestamps();
        });
        Schema::create('cj_agent_logs', function (Blueprint $t) {
            $t->id(); $t->string('tool'); $t->json('input'); $t->json('output'); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['agent_logs','proposals','alternatives','recipe_items','menus','price_history','ingredients'] as $n) {
            Schema::dropIfExists("cj_$n");
        }
    }
};
