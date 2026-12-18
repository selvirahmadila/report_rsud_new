<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('asset') && Schema::hasColumn('asset', 'kode_asset')) {
            $uniqueIndexNames = collect(Schema::getIndexes('asset'))
                ->filter(fn (array $index): bool => ($index['unique'] ?? false) && in_array('kode_asset', $index['columns'] ?? [], true))
                ->pluck('name')->all();
            Schema::table('asset', function (Blueprint $table) use ($uniqueIndexNames): void {
                foreach ($uniqueIndexNames as $indexName) {
                    $table->dropUnique($indexName);
                }
                $table->dropColumn('kode_asset');
            });
        }

        if (Schema::hasTable('barang_order_perbaikan_detail') && !Schema::hasColumn('barang_order_perbaikan_detail', 'ruangan_pelapor_id')) {
            Schema::table('barang_order_perbaikan_detail', function (Blueprint $table): void {
                $table->integer('ruangan_pelapor_id')->nullable()->after('barang_id')->index();
                $table->string('kondisi_asset_sebelum_order', 30)->nullable()->after('ruangan_pelapor_id');
                $table->foreign('ruangan_pelapor_id', 'fk_bopd_room_reported')->references('id')->on('ruangan')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('barang_order_perbaikan_detail') && Schema::hasColumn('barang_order_perbaikan_detail', 'ruangan_pelapor_id')) {
            Schema::table('barang_order_perbaikan_detail', function (Blueprint $table): void {
                $table->dropForeign('fk_bopd_room_reported');
                $table->dropIndex(['ruangan_pelapor_id']);
                $table->dropColumn(['ruangan_pelapor_id', 'kondisi_asset_sebelum_order']);
            });
        }

        if (Schema::hasTable('asset') && !Schema::hasColumn('asset', 'kode_asset')) {
            Schema::table('asset', function (Blueprint $table): void {
                $table->string('kode_asset', 120)->nullable()->unique();
            });
        }
    }
};
