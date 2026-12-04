<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestamp('completed_at')->nullable()->after('delivered_at');
            $table->decimal('loyalty_discount_amount', 15, 2)->default(0)->after('discount_amount');
        });

        Schema::table('loyalty_point_transactions', function (Blueprint $table): void {
            $table->foreignId('source_transaction_id')
                ->nullable()
                ->after('order_id')
                ->constrained('loyalty_point_transactions')
                ->nullOnDelete();
        });

        DB::table('orders')
            ->where('status', 'completed')
            ->orderBy('id')
            ->chunkById(500, function ($orders): void {
                foreach ($orders as $order) {
                    $completedAt = DB::table('order_status_histories')
                        ->where('order_id', $order->id)
                        ->where('status', 'completed')
                        ->latest('created_at')
                        ->value('created_at')
                        ?? $order->delivered_at
                        ?? $order->updated_at
                        ?? $order->created_at;

                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update(['completed_at' => $completedAt]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loyalty_point_transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('source_transaction_id');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['completed_at', 'loyalty_discount_amount']);
        });
    }
};
