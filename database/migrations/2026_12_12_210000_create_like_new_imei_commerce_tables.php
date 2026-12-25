<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('warranty_packages')) {
            Schema::create('warranty_packages', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name', 150);
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('extra_months')->default(0);
                $table->decimal('price', 15, 2)->default(0);
                $table->string('applies_to', 20)->default('all')->index();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('used_device_units')) {
            Schema::create('used_device_units', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('trade_in_request_id')->nullable()->constrained('trade_in_requests')->nullOnDelete();
                $table->string('imei', 20)->unique();
                $table->string('serial_number', 100)->nullable()->unique();
                $table->string('cosmetic_grade', 10)->default('99%')->index();
                $table->unsignedTinyInteger('battery_health_percent')->default(95)->index();
                $table->unsignedInteger('charge_cycles')->nullable();
                $table->string('origin_market', 30)->default('VN/A')->index();
                $table->text('appearance_notes')->nullable();
                $table->string('accessories_included', 255)->nullable();
                $table->decimal('cost_price', 15, 2)->nullable();
                $table->decimal('selling_price', 15, 2);
                $table->decimal('compare_at_price', 15, 2)->nullable();
                $table->unsignedSmallInteger('warranty_months')->default(6);
                $table->string('status', 20)->default('qc_pending')->index();
                $table->boolean('is_published')->default(false)->index();
                $table->foreignId('locked_by_order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->timestamp('locked_until')->nullable()->index();
                $table->timestamp('sold_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['product_id', 'status', 'is_published'], 'idx_used_units_listing');
                $table->index(['branch_id', 'status'], 'idx_used_units_branch_status');
            });
        }

        if (! Schema::hasTable('used_device_unit_images')) {
            Schema::create('used_device_unit_images', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('used_device_unit_id')->constrained('used_device_units')->cascadeOnDelete();
                $table->string('image_url', 500);
                $table->string('caption', 180)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_primary')->default(false);
                $table->timestamps();

                $table->index(['used_device_unit_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('used_device_qc_reports')) {
            Schema::create('used_device_qc_reports', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('used_device_unit_id')->constrained('used_device_units')->cascadeOnDelete();
                $table->foreignId('inspector_id')->nullable()->constrained('users')->nullOnDelete();
                $table->json('checklist');
                $table->string('overall_result', 30)->default('passed');
                $table->text('summary_note')->nullable();
                $table->timestamp('inspected_at')->useCurrent();
                $table->timestamps();

                $table->index(['used_device_unit_id', 'inspected_at']);
            });
        }

        if (! Schema::hasTable('branch_transfers')) {
            Schema::create('branch_transfers', function (Blueprint $table): void {
                $table->id();
                $table->string('transfer_code', 40)->unique();
                $table->foreignId('used_device_unit_id')->constrained('used_device_units')->cascadeOnDelete();
                $table->foreignId('from_branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('to_branch_id')->constrained('branches')->restrictOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('customer_name', 120);
                $table->string('customer_phone', 20);
                $table->decimal('deposit_amount', 15, 2)->default(500000);
                $table->string('status', 20)->default('requested')->index();
                $table->text('note')->nullable();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->date('eta_date')->nullable();
                $table->timestamps();

                $table->index(['used_device_unit_id', 'status']);
            });
        }

        if (! Schema::hasTable('stock_alert_subscriptions')) {
            Schema::create('stock_alert_subscriptions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('email', 180);
                $table->string('phone', 20)->nullable();
                $table->string('preferred_grade', 10)->nullable();
                $table->unsignedTinyInteger('min_battery_health')->nullable();
                $table->timestamp('notified_at')->nullable();
                $table->timestamps();

                $table->index(['product_id', 'email']);
            });
        }

        if (Schema::hasTable('cart_items')) {
            Schema::table('cart_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('cart_items', 'used_device_unit_id')) {
                    $table->foreignId('used_device_unit_id')
                        ->nullable()
                        ->after('product_variant_id')
                        ->constrained('used_device_units')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('cart_items', 'warranty_package_id')) {
                    $table->foreignId('warranty_package_id')
                        ->nullable()
                        ->after('used_device_unit_id')
                        ->constrained('warranty_packages')
                        ->nullOnDelete();
                }
            });

            // Đảm bảo có index riêng cho cart_id & product_variant_id trước khi bỏ unique cũ
            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                $indexes = collect(DB::select('SHOW INDEX FROM cart_items'))->pluck('Key_name')->unique()->all();

                if (! in_array('cart_items_cart_id_idx', $indexes, true)) {
                    Schema::table('cart_items', function (Blueprint $table): void {
                        $table->index('cart_id', 'cart_items_cart_id_idx');
                    });
                }

                if (! in_array('cart_items_variant_id_idx', $indexes, true)) {
                    Schema::table('cart_items', function (Blueprint $table): void {
                        $table->index('product_variant_id', 'cart_items_variant_id_idx');
                    });
                }

                if (in_array('cart_variant_unique', $indexes, true)) {
                    Schema::table('cart_items', function (Blueprint $table): void {
                        $table->dropUnique('cart_variant_unique');
                    });
                }

                if (! in_array('cart_unit_unique', $indexes, true)) {
                    Schema::table('cart_items', function (Blueprint $table): void {
                        $table->unique(['cart_id', 'used_device_unit_id'], 'cart_unit_unique');
                    });
                }
            } else {
                // SQLite (PHPUnit)
                Schema::table('cart_items', function (Blueprint $table): void {
                    try {
                        $table->dropUnique('cart_variant_unique');
                    } catch (Throwable) {
                    }
                    $table->unique(['cart_id', 'used_device_unit_id'], 'cart_unit_unique');
                });
            }
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('order_items', 'used_device_unit_id')) {
                    $table->foreignId('used_device_unit_id')
                        ->nullable()
                        ->after('product_variant_id')
                        ->constrained('used_device_units')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('order_items', 'imei_snapshot')) {
                    $table->string('imei_snapshot', 20)->nullable()->after('used_device_unit_id');
                }

                if (! Schema::hasColumn('order_items', 'warranty_package_id')) {
                    $table->foreignId('warranty_package_id')
                        ->nullable()
                        ->after('imei_snapshot')
                        ->constrained('warranty_packages')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('order_items', 'warranty_package_name')) {
                    $table->string('warranty_package_name', 150)->nullable()->after('warranty_package_id');
                }

                if (! Schema::hasColumn('order_items', 'warranty_package_price')) {
                    $table->decimal('warranty_package_price', 15, 2)->default(0)->after('warranty_package_name');
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                if (! Schema::hasColumn('orders', 'fulfillment_type')) {
                    $table->string('fulfillment_type', 20)->default('delivery')->after('shipping_method')->index();
                }

                if (! Schema::hasColumn('orders', 'pickup_branch_id')) {
                    $table->foreignId('pickup_branch_id')
                        ->nullable()
                        ->after('fulfillment_type')
                        ->constrained('branches')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                if (Schema::hasColumn('orders', 'pickup_branch_id')) {
                    $table->dropConstrainedForeignId('pickup_branch_id');
                }
                if (Schema::hasColumn('orders', 'fulfillment_type')) {
                    $table->dropIndex(['fulfillment_type']);
                    $table->dropColumn('fulfillment_type');
                }
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table): void {
                if (Schema::hasColumn('order_items', 'warranty_package_id')) {
                    $table->dropConstrainedForeignId('warranty_package_id');
                }
                if (Schema::hasColumn('order_items', 'used_device_unit_id')) {
                    $table->dropConstrainedForeignId('used_device_unit_id');
                }
                foreach (['imei_snapshot', 'warranty_package_name', 'warranty_package_price'] as $col) {
                    if (Schema::hasColumn('order_items', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('cart_items')) {
            Schema::table('cart_items', function (Blueprint $table): void {
                try {
                    $table->dropUnique('cart_unit_unique');
                } catch (Throwable) {
                }
                if (Schema::hasColumn('cart_items', 'warranty_package_id')) {
                    $table->dropConstrainedForeignId('warranty_package_id');
                }
                if (Schema::hasColumn('cart_items', 'used_device_unit_id')) {
                    $table->dropConstrainedForeignId('used_device_unit_id');
                }
            });
        }

        Schema::dropIfExists('stock_alert_subscriptions');
        Schema::dropIfExists('branch_transfers');
        Schema::dropIfExists('used_device_qc_reports');
        Schema::dropIfExists('used_device_unit_images');
        Schema::dropIfExists('used_device_units');
        Schema::dropIfExists('warranty_packages');
    }
};
