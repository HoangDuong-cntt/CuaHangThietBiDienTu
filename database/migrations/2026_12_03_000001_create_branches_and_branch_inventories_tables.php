<?php

use App\Models\StoreSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('phone', 20);
            $table->string('province', 100);
            $table->string('ward', 100);
            $table->string('street_address', 255);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('branch_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->timestamps();

            $table->unique(['branch_id', 'product_variant_id']);
        });

        $origin = StoreSetting::originAddress();
        $now = now();

        $defaultBranchId = DB::table('branches')->insertGetId([
            'code' => 'CN-MAIN',
            'name' => $origin['name'] !== '' ? $origin['name'] : 'Chi nhánh chính',
            'phone' => $origin['phone'] !== '' ? $origin['phone'] : '0901234567',
            'province' => $origin['province'] !== '' ? $origin['province'] : 'Tỉnh Khánh Hòa',
            'ward' => $origin['ward'] !== '' ? $origin['ward'] : 'Phường Bắc Nha Trang',
            'street_address' => $origin['street_address'] !== '' ? $origin['street_address'] : '02 Nguyễn Đình Chiểu',
            'is_default' => true,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (Schema::hasTable('product_variants')) {
            $variants = DB::table('product_variants')
                ->select(['id', 'stock_quantity', 'low_stock_threshold'])
                ->get();

            $rows = [];
            foreach ($variants as $variant) {
                $rows[] = [
                    'branch_id' => $defaultBranchId,
                    'product_variant_id' => $variant->id,
                    'stock_quantity' => max(0, (int) $variant->stock_quantity),
                    'low_stock_threshold' => max(0, (int) ($variant->low_stock_threshold ?? 5)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table('branch_inventories')->insert($chunk);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_inventories');
        Schema::dropIfExists('branches');
    }
};
