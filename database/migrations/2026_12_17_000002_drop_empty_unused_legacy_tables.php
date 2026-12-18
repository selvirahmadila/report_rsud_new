<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['asset_perbaikan_lama', 'asset_mutasi_lama'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (Schema::hasTable($tableName) && !DB::table($tableName)->exists()) {
                Schema::drop($tableName);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('asset_mutasi_lama')) {
            Schema::create('asset_mutasi_lama', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('barang_id')->index();
                $table->integer('dari_ruangan_id')->nullable()->index();
                $table->integer('ke_ruangan_id')->nullable()->index();
                $table->integer('diubah_oleh_id')->nullable()->index();
                $table->timestamp('tanggal_pindah')->useCurrent();
                $table->text('catatan')->nullable();
            });
        }

        if (!Schema::hasTable('asset_perbaikan_lama')) {
            Schema::create('asset_perbaikan_lama', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('order_perbaikan_id')->index();
                $table->unsignedInteger('dicatat_oleh_id')->nullable()->index();
                $table->text('tindakan_perbaikan');
                $table->timestamp('tanggal_perbaikan')->nullable();
                $table->decimal('biaya', 15, 2)->nullable();
                $table->text('hasil_perbaikan')->nullable();
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }
    }
};
