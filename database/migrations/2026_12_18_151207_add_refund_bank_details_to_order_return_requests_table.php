<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_return_requests', function (Blueprint $table): void {
            $table->string('refund_bank_name', 80)->nullable()->after('refund_method');
            $table->string('refund_bank_account_number', 50)->nullable()->after('refund_bank_name');
            $table->string('refund_bank_account_name', 120)->nullable()->after('refund_bank_account_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_return_requests', function (Blueprint $table): void {
            $table->dropColumn([
                'refund_bank_name',
                'refund_bank_account_number',
                'refund_bank_account_name',
            ]);
        });
    }
};
