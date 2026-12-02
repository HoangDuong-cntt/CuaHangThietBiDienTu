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
        Schema::create('store_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            'store_name' => config('store.origin.name', 'SmartTech D&D'),
            'store_phone' => config('store.origin.phone', '0901234567'),
            'store_province' => config('store.origin.province', 'Tỉnh Khánh Hòa'),
            'store_ward' => config('store.origin.ward', 'Phường Bắc Nha Trang'),
            'store_street_address' => config('store.origin.street_address', '02 Nguyễn Đình Chiểu'),
            'freeship_min_subtotal' => (string) config('store.freeship.min_subtotal', 5000000),
            'freeship_discount_amount' => (string) config('store.freeship.discount_amount', 30000),
        ];

        foreach ($defaults as $key => $value) {
            DB::table('store_settings')->insert([
                'key' => $key,
                'value' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
