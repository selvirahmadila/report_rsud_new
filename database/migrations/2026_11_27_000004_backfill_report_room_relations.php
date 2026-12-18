<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE reports
            INNER JOIN ruangan ON ruangan.nama_ruangan = reports.ruangan
            SET reports.ruangan_id = ruangan.id
            WHERE reports.ruangan_id IS NULL
        SQL);
    }

    public function down(): void
    {
        // Existing report room relations are retained during rollback.
    }
};
