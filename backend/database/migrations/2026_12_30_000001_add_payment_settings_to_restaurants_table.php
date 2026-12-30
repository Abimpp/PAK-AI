<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table): void {
            $table->string('qris_mode', 20)->default('local')->after('opening_cash_balance');
            $table->text('qris_static_payload')->nullable()->after('qris_mode');
            $table->string('qris_image_path', 255)->nullable()->after('qris_static_payload');
            $table->string('payment_gateway_provider', 30)->default('midtrans')->after('qris_image_path');
            $table->string('payment_gateway_environment', 20)->default('sandbox')->after('payment_gateway_provider');
            $table->text('payment_gateway_credentials')->nullable()->after('payment_gateway_environment');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table): void {
            $table->dropColumn([
                'qris_mode',
                'qris_static_payload',
                'qris_image_path',
                'payment_gateway_provider',
                'payment_gateway_environment',
                'payment_gateway_credentials',
            ]);
        });
    }
};
