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
        if (! Schema::hasColumn('products', 'tracks_devices')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->boolean('tracks_devices')->default(false)->after('warranty_months');
            });
        }

        if (! Schema::hasTable('devices')) {
            Schema::create('devices', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
                $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('customer_phone', 20);
                $table->string('serial_number', 100)->nullable()->unique();
                $table->string('imei', 20)->nullable()->unique();
                $table->date('warranty_started_at');
                $table->unsignedSmallInteger('warranty_months_snapshot');
                $table->date('warranty_expires_at');
                $table->timestamps();

                $table->index(['user_id', 'customer_phone']);
            });
        }

        if (! Schema::hasTable('device_service_histories')) {
            Schema::create('device_service_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('device_id')->constrained()->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('service_type', 30);
                $table->text('description');
                $table->text('parts_replaced')->nullable();
                $table->date('serviced_at');
                $table->timestamps();

                $table->index(['device_id', 'serviced_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_service_histories');
        Schema::dropIfExists('devices');

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('tracks_devices');
        });
    }
};
