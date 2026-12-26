<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profit_targets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->decimal('target_amount', 14, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();

            $table->index(['restaurant_id', 'start_date', 'end_date']);
        });

        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->timestamps();

            $table->index(['restaurant_id', 'created_at']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('session_id')->constrained('chat_sessions')->cascadeOnDelete();
            $table->string('sender', 10);
            $table->longText('message');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['session_id', 'created_at']);
        });

        Schema::create('ai_recommendations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('session_id')->nullable()->constrained('chat_sessions')->nullOnDelete();
            $table->foreignUuid('profit_target_id')->nullable()->constrained('profit_targets')->nullOnDelete();
            $table->string('type', 30);
            $table->string('status', 20)->default('pending');
            $table->string('title', 200);
            $table->text('explanation');
            $table->decimal('cost_snapshot', 14, 2)->nullable();
            $table->json('recommendation_data');
            $table->timestamps();

            $table->index(['restaurant_id', 'type', 'status'], 'ai_recs_rest_type_status_idx');
            $table->index(['restaurant_id', 'status', 'created_at'], 'ai_recs_rest_status_created_idx');
        });

        Schema::create('agent_execution_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('session_id')->nullable()->constrained('chat_sessions')->nullOnDelete();
            $table->foreignUuid('recommendation_id')->nullable()->constrained('ai_recommendations')->nullOnDelete();
            $table->string('workflow_type', 40);
            $table->unsignedSmallInteger('step_order')->default(1);
            $table->string('tool_name', 80);
            $table->json('input_payload')->nullable();
            $table->json('output_summary')->nullable();
            $table->string('status', 20)->default('success');
            $table->unsignedInteger('latency_ms')->default(0);
            $table->timestamps();

            $table->index(['restaurant_id', 'workflow_type', 'created_at'], 'agent_logs_rest_workflow_created_idx');
            $table->index(['recommendation_id', 'step_order'], 'agent_logs_rec_step_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_execution_logs');
        Schema::dropIfExists('ai_recommendations');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_sessions');
        Schema::dropIfExists('profit_targets');
    }
};
