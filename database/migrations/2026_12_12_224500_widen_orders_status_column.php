<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `status` VARCHAR(40) NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `payment_method` VARCHAR(30) NOT NULL DEFAULT 'cod'");
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `payment_status` VARCHAR(30) NOT NULL DEFAULT 'unpaid'");
        }
    }

    public function down(): void
    {
        // Giữ VARCHAR(40) để tránh làm mất dữ liệu các trạng thái mới như ready_for_pickup, in_transfer, expired.
    }
};
