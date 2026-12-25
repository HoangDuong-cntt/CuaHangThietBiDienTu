<?php

use App\Support\RbacMatrix;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        RbacMatrix::sync();
    }

    public function down(): void
    {
        // Không xóa vai trò/quyền để tránh mất cấu hình phân quyền của quản trị viên.
    }
};
