<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cj_menus', function (Blueprint $t) {
            $t->text('instructions')->nullable()->after('target_margin');
            $t->string('image_url', 500)->nullable()->after('instructions');
        });
    }

    public function down(): void
    {
        Schema::table('cj_menus', function (Blueprint $t) {
            $t->dropColumn(['instructions', 'image_url']);
        });
    }
};
