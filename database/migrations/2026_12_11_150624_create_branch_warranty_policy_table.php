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
        Schema::create('branch_warranty_policy', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warranty_policy_id')->constrained()->cascadeOnDelete();
            $table->primary(['branch_id', 'warranty_policy_id']);
        });

        $branchIds = DB::table('branches')->where('is_active', true)->pluck('id');
        $policyIds = DB::table('warranty_policies')->pluck('id');
        $assignments = [];

        foreach ($policyIds as $policyId) {
            foreach ($branchIds as $branchId) {
                $assignments[] = [
                    'branch_id' => $branchId,
                    'warranty_policy_id' => $policyId,
                ];

                if (count($assignments) === 500) {
                    DB::table('branch_warranty_policy')->insertOrIgnore($assignments);
                    $assignments = [];
                }
            }
        }

        if ($assignments !== []) {
            DB::table('branch_warranty_policy')->insertOrIgnore($assignments);
        }

        DB::table('warranty_policies')
            ->where(
                'receiving_branches',
                'D&D - Chi nhánh Trung tâm, 02 Nguyễn Đình Chiểu, phường Bắc Nha Trang, tỉnh Khánh Hòa. Hotline CSKH: 1900 8888. Khách ở xa vui lòng liên hệ hotline để nhận hướng dẫn đóng gói và gửi máy.',
            )
            ->update([
                'receiving_branches' => 'Khách ở xa vui lòng liên hệ chi nhánh qua số điện thoại hiển thị để nhận hướng dẫn đóng gói và gửi máy.',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branch_warranty_policy');
    }
};
