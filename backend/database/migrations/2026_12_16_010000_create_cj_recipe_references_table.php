<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cj_recipe_references', function (Blueprint $t) {
            $t->id();
            $t->string('category', 30)->index();
            $t->string('title', 255)->index();
            $t->text('ingredients');
            $t->text('steps');
            $t->unsignedInteger('loves')->default(0)->index();
            $t->string('url', 500)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cj_recipe_references');
    }
};
