<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'is_preorder_enabled')) {
                $table->boolean('is_preorder_enabled')->default(false)->after('is_active');
            }
            if (! Schema::hasColumn('products', 'preorder_release_at')) {
                $table->timestamp('preorder_release_at')->nullable()->after('is_preorder_enabled');
            }
            if (! Schema::hasColumn('products', 'preorder_arrived_at')) {
                $table->timestamp('preorder_arrived_at')->nullable()->after('preorder_release_at');
            }
            if (! Schema::hasColumn('products', 'preorder_public_sale_at')) {
                $table->timestamp('preorder_public_sale_at')->nullable()->after('preorder_arrived_at');
            }
            if (! Schema::hasColumn('products', 'preorder_priority_hours')) {
                $table->unsignedSmallInteger('preorder_priority_hours')->default(24)->after('preorder_public_sale_at');
            }
            if (! Schema::hasColumn('products', 'preorder_limit')) {
                $table->unsignedInteger('preorder_limit')->nullable()->after('preorder_priority_hours');
            }
            if (! Schema::hasColumn('products', 'preorder_perk_text')) {
                $table->string('preorder_perk_text', 255)->nullable()->after('preorder_limit');
            }
            if (! Schema::hasColumn('products', 'preorder_note')) {
                $table->text('preorder_note')->nullable()->after('preorder_perk_text');
            }
        });

        if (! Schema::hasTable('product_preorders')) {
            Schema::create('product_preorders', function (Blueprint $table): void {
                $table->id();
                $table->string('preorder_code', 32)->unique();
                $table->string('access_token', 64)->unique();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('preferred_branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('customer_name', 120);
                $table->string('customer_phone', 20);
                $table->string('customer_email', 150);
                $table->string('fulfillment_preference', 20)->default('delivery');
                $table->string('shipping_address', 255)->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->string('note', 500)->nullable();
                $table->string('status', 30)->default('reserved');
                $table->timestamp('notified_at')->nullable();
                $table->timestamp('priority_expires_at')->nullable();
                $table->foreignId('converted_order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->timestamp('converted_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('cancel_reason', 255)->nullable();
                $table->text('admin_note')->nullable();
                $table->timestamps();

                $table->index(['product_id', 'status'], 'product_preorders_product_status_idx');
                $table->index(['customer_email', 'status'], 'product_preorders_email_status_idx');
                $table->index(['preorder_code', 'customer_phone'], 'product_preorders_lookup_idx');
                $table->index(['user_id', 'status'], 'product_preorders_user_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_preorders');

        Schema::table('products', function (Blueprint $table): void {
            $columns = [
                'is_preorder_enabled',
                'preorder_release_at',
                'preorder_arrived_at',
                'preorder_public_sale_at',
                'preorder_priority_hours',
                'preorder_limit',
                'preorder_perk_text',
                'preorder_note',
            ];

            $existing = array_values(array_filter(
                $columns,
                static fn (string $column): bool => Schema::hasColumn('products', $column),
            ));

            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
