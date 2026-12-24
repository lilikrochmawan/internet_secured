<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE tb_paket MODIFY COLUMN id_pmikrotik VARCHAR(100) NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tb_paket MODIFY COLUMN id_pmikrotik VARCHAR(20) NULL");
    }
};
