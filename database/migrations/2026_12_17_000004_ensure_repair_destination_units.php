<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('units')) {
            return;
        }

        foreach ([['nama_unit' => 'IT', 'kode_unit' => 'IT'], ['nama_unit' => 'IPSRS', 'kode_unit' => 'IPSRS']] as $unit) {
            if (!DB::table('units')->whereRaw('UPPER(nama_unit) = ?', [$unit['nama_unit']])->exists()) {
                DB::table('units')->insertOrIgnore($unit + ['aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Keep destination units because user accounts may have been assigned to them.
    }
};
