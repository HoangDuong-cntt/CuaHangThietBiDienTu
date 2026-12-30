<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_return_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_return_requests', 'refund_proof_photo')) {
                $table->string('refund_proof_photo', 255)
                    ->nullable()
                    ->after('refund_reference');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_return_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('order_return_requests', 'refund_proof_photo')) {
                $table->dropColumn('refund_proof_photo');
            }
        });
    }
};
