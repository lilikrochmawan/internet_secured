<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_pgate', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_pgate', 'provider')) {
                $table->string('provider', 30)->default('midtrans')->after('id_pgat');
            }
            if (!Schema::hasColumn('tbl_pgate', 'duitku_merchant_code')) {
                $table->string('duitku_merchant_code', 100)->nullable()->after('mode');
            }
            if (!Schema::hasColumn('tbl_pgate', 'duitku_api_key')) {
                $table->string('duitku_api_key', 255)->nullable()->after('duitku_merchant_code');
            }
            if (!Schema::hasColumn('tbl_pgate', 'duitku_mode')) {
                $table->string('duitku_mode', 20)->default('sandbox')->after('duitku_api_key');
            }
            if (!Schema::hasColumn('tbl_pgate', 'duitku_qris_method')) {
                $table->string('duitku_qris_method', 20)->default('SP')->after('duitku_mode');
            }
            if (!Schema::hasColumn('tbl_pgate', 'duitku_va_method')) {
                $table->string('duitku_va_method', 20)->default('BC')->after('duitku_qris_method');
            }
            if (!Schema::hasColumn('tbl_pgate', 'duitku_retail_method')) {
                $table->string('duitku_retail_method', 20)->default('FT')->after('duitku_va_method');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_pgate', function (Blueprint $table) {
            $cols = [
                'provider',
                'duitku_merchant_code',
                'duitku_api_key',
                'duitku_mode',
                'duitku_qris_method',
                'duitku_va_method',
                'duitku_retail_method',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('tbl_pgate', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
