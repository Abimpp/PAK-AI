<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cj_chat_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable();
            $t->foreignId('menu_id')->nullable();
            $t->text('question');
            $t->text('context_snapshot')->nullable();
            $t->text('reply');
            $t->string('feedback', 10)->nullable(); // up, down
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cj_chat_logs');
    }
};
