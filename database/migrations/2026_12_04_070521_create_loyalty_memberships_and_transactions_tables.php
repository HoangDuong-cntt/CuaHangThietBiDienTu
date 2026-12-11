<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('loyalty_memberships')) {
            Schema::create('loyalty_memberships', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
                $table->unsignedBigInteger('available_points')->default(0);
                $table->unsignedBigInteger('pending_points')->default(0);
                $table->timestamps();
            });
        }

        DB::table('users')->orderBy('id')->chunkById(500, function ($users): void {
            $timestamp = now();
            $memberships = $users->map(static fn (object $user): array => [
                'user_id' => $user->id,
                'available_points' => 0,
                'pending_points' => 0,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->all();

            if ($memberships !== []) {
                DB::table('loyalty_memberships')->insertOrIgnore($memberships);
            }
        });

        if (! Schema::hasTable('loyalty_point_transactions')) {
            Schema::create('loyalty_point_transactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('loyalty_membership_id')->constrained()->restrictOnDelete();
                $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 32);
                $table->string('bucket', 16);
                $table->bigInteger('points');
                $table->string('idempotency_key', 120);
                $table->string('reason')->nullable();
                $table->timestamp('available_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->unique(['loyalty_membership_id', 'idempotency_key'], 'loyalty_transaction_idempotency_unique');
                $table->index(['loyalty_membership_id', 'bucket', 'expires_at'], 'loyalty_transaction_balance_index');
                $table->index(['bucket', 'available_at'], 'loyalty_transaction_pending_index');
            });
        }

        if (! Schema::hasTable('loyalty_point_allocations')) {
            Schema::create('loyalty_point_allocations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('debit_transaction_id')->constrained('loyalty_point_transactions')->cascadeOnDelete();
                $table->foreignId('credit_transaction_id')->constrained('loyalty_point_transactions')->restrictOnDelete();
                $table->unsignedBigInteger('points');
                $table->timestamps();
                $table->unique(['debit_transaction_id', 'credit_transaction_id'], 'loyalty_allocation_pair_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_point_allocations');
        Schema::dropIfExists('loyalty_point_transactions');
        Schema::dropIfExists('loyalty_memberships');
    }
};
