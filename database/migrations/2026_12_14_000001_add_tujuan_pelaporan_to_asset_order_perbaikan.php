<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('asset_order_perbaikan') && !Schema::hasColumn('asset_order_perbaikan', 'tujuan_pelaporan')) {
            Schema::table('asset_order_perbaikan', function (Blueprint $table): void {
                $table->string('tujuan_pelaporan', 20)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('asset_order_perbaikan', 'tujuan_pelaporan')) {
            Schema::table('asset_order_perbaikan', function (Blueprint $table): void {
                $table->dropIndex(['tujuan_pelaporan']);
                $table->dropColumn('tujuan_pelaporan');
            });
        }
    }
};
