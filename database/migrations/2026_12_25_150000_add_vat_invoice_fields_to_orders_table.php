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
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'invoice_requested')) {
                $table->boolean('invoice_requested')->default(false)->after('note');
            }
            if (! Schema::hasColumn('orders', 'invoice_company_name')) {
                $table->string('invoice_company_name', 255)->nullable()->after('invoice_requested');
            }
            if (! Schema::hasColumn('orders', 'invoice_tax_code')) {
                $table->string('invoice_tax_code', 30)->nullable()->after('invoice_company_name');
            }
            if (! Schema::hasColumn('orders', 'invoice_address')) {
                $table->string('invoice_address', 500)->nullable()->after('invoice_tax_code');
            }
            if (! Schema::hasColumn('orders', 'invoice_email')) {
                $table->string('invoice_email', 255)->nullable()->after('invoice_address');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('orders', 'invoice_requested') ? 'invoice_requested' : null,
                Schema::hasColumn('orders', 'invoice_company_name') ? 'invoice_company_name' : null,
                Schema::hasColumn('orders', 'invoice_tax_code') ? 'invoice_tax_code' : null,
                Schema::hasColumn('orders', 'invoice_address') ? 'invoice_address' : null,
                Schema::hasColumn('orders', 'invoice_email') ? 'invoice_email' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
