<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->string('payment_provider', 30)->nullable()->after('payment_method');
            $table->string('payment_reference', 64)->nullable()->unique()->after('payment_provider');
            $table->string('gateway_transaction_id', 100)->nullable()->index()->after('payment_reference');
            $table->string('payment_status', 30)->default('settled')->after('status');
            $table->timestamp('payment_expires_at')->nullable()->after('payment_status');
            $table->timestamp('paid_at')->nullable()->after('payment_expires_at');
            $table->timestamp('stock_deducted_at')->nullable()->after('paid_at');
            $table->decimal('estimated_mdr_fee', 12, 2)->default(0)->after('stock_deducted_at');
            $table->json('payment_metadata')->nullable()->after('estimated_mdr_fee');

            $table->index(['restaurant_id', 'payment_status'], 'sales_rest_pay_status_idx');
        });

        DB::table('sales')
            ->where('payment_method', 'transfer')
            ->update(['payment_method' => 'qris']);

        DB::table('sales')
            ->whereNull('payment_provider')
            ->where('payment_method', 'cash')
            ->update(['payment_provider' => 'cash']);

        DB::table('sales')
            ->whereNull('payment_provider')
            ->where('payment_method', 'qris')
            ->update(['payment_provider' => 'qris_local']);

        DB::table('sales')
            ->where('status', 'paid')
            ->update([
                'payment_status' => 'settled',
                'paid_at' => DB::raw('transaction_date'),
                'stock_deducted_at' => DB::raw('transaction_date'),
                'estimated_mdr_fee' => 0,
            ]);

        DB::table('sales')
            ->where('status', 'void')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('cash_transactions')
                    ->whereColumn('cash_transactions.sale_id', 'sales.id');
            })
            ->update([
                'payment_status' => 'settled',
                'paid_at' => DB::raw('transaction_date'),
                'stock_deducted_at' => DB::raw('transaction_date'),
            ]);

        DB::table('sales')
            ->where('status', 'void')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('cash_transactions')
                    ->whereColumn('cash_transactions.sale_id', 'sales.id');
            })
            ->update([
                'payment_status' => 'cancelled',
            ]);
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropUnique(['payment_reference']);
            $table->dropIndex(['gateway_transaction_id']);
            $table->dropIndex('sales_rest_pay_status_idx');

            $table->dropColumn([
                'payment_provider',
                'payment_reference',
                'gateway_transaction_id',
                'payment_status',
                'payment_expires_at',
                'paid_at',
                'stock_deducted_at',
                'estimated_mdr_fee',
                'payment_metadata',
            ]);
        });
    }
};
