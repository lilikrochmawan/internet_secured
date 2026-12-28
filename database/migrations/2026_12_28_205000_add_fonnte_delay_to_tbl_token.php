<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_token', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_token', 'fonnte_delay')) {
                $table->unsignedInteger('fonnte_delay')->default(5)->after('token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tbl_token', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_token', 'fonnte_delay')) {
                $table->dropColumn('fonnte_delay');
            }
        });
    }
};
