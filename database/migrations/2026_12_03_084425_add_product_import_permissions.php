<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ([
            ['create_products', 'Thêm sản phẩm qua nhập Excel'],
            ['edit_products', 'Cập nhật sản phẩm qua nhập Excel'],
        ] as [$name, $description]) {
            DB::table('permissions')->updateOrInsert(['name' => $name], ['group_name' => 'Sản phẩm', 'description' => $description, 'created_at' => now(), 'updated_at' => now()]);
        }

        $productManagerRoles = DB::table('role_has_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('permissions.name', 'manage_products')
            ->pluck('role_has_permissions.role_id');
        $permissionIds = DB::table('permissions')->whereIn('name', ['create_products', 'edit_products'])->pluck('id');
        foreach ($productManagerRoles as $roleId) {
            foreach ($permissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', ['create_products', 'edit_products'])->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
