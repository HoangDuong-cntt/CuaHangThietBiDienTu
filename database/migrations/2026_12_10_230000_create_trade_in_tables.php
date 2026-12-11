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
        Schema::create('trade_in_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('model_name', 180);
            $table->string('storage_variant', 60)->nullable();
            $table->string('thumbnail_url', 500)->nullable();
            $table->decimal('max_trade_in_price', 15, 2);
            $table->unsignedTinyInteger('bonus_percent')->default(10);
            $table->decimal('max_bonus_amount', 15, 2)->default(2000000);
            $table->boolean('accept_non_working')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'category_id', 'brand_id']);
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('trade_in_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_code', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            if (Schema::hasTable('devices')) {
                $table->foreignId('customer_device_id')->nullable()->constrained('devices')->nullOnDelete();
            } else {
                $table->unsignedBigInteger('customer_device_id')->nullable()->index();
            }
            $table->foreignId('trade_in_device_id')->nullable()->constrained('trade_in_devices')->nullOnDelete();
            $table->string('custom_device_name', 180)->nullable();
            $table->string('device_serial_imei', 80)->nullable();
            $table->json('condition_answers');
            $table->string('condition_grade', 20)->default('grade_1');
            $table->json('photos')->nullable();
            $table->string('trade_mode', 20)->default('upgrade'); // upgrade | sell_only
            $table->foreignId('target_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('target_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->decimal('target_product_price', 15, 2)->nullable();
            $table->decimal('estimated_device_price', 15, 2)->default(0);
            $table->decimal('estimated_bonus', 15, 2)->default(0);
            $table->decimal('estimated_total', 15, 2)->default(0);
            $table->decimal('final_device_price', 15, 2)->nullable();
            $table->decimal('final_bonus', 15, 2)->nullable();
            $table->decimal('final_total', 15, 2)->nullable();
            $table->string('settlement_method', 30)->nullable(); // voucher | store_credit
            $table->string('customer_name', 120);
            $table->string('customer_phone', 20);
            $table->string('customer_email', 150)->nullable();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->date('appointment_date')->nullable();
            $table->string('appointment_slot', 40)->nullable();
            $table->text('customer_note')->nullable();
            $table->text('inspection_note')->nullable();
            $table->string('status', 30)->default('pending');
            $table->foreignId('issued_coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->foreignId('linked_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['customer_phone']);
            $table->index(['branch_id', 'appointment_date']);
        });

        Schema::create('trade_in_request_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trade_in_request_id')->constrained('trade_in_requests')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['trade_in_request_id', 'created_at']);
        });

        $now = now();
        DB::table('permissions')->insertOrIgnore([
            'name' => 'manage_trade_in',
            'group_name' => 'Tiếp thị',
            'description' => 'Quản lý bảng giá và duyệt phiếu thu cũ đổi mới',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $permissionId = DB::table('permissions')->where('name', 'manage_trade_in')->value('id');
        if ($permissionId !== null) {
            $roleIds = DB::table('roles')->whereIn('name', ['admin', 'sales_staff'])->pluck('id');
            foreach ($roleIds as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'manage_trade_in')->value('id');
        if ($permissionId !== null) {
            DB::table('role_has_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        Schema::dropIfExists('trade_in_request_histories');
        Schema::dropIfExists('trade_in_requests');
        Schema::dropIfExists('trade_in_devices');
    }
};
