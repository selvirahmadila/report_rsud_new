<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('asset_order_perbaikan') && !Schema::hasColumn('asset_order_perbaikan', 'judul')) {
            Schema::table('asset_order_perbaikan', function (Blueprint $table): void {
                $table->string('judul', 150)->nullable();
            });
        }

        if (Schema::hasTable('asset_order_perbaikan_detail') && !Schema::hasColumn('asset_order_perbaikan_detail', 'barang_id')) {
            Schema::table('asset_order_perbaikan_detail', function (Blueprint $table): void {
                $table->unsignedInteger('barang_id')->nullable()->index();
            });
        }

        if (Schema::hasColumn('asset_order_perbaikan_detail', 'asset_id')) {
            $assetColumn = collect(Schema::getColumns('asset_order_perbaikan_detail'))->firstWhere('name', 'asset_id');
            if ($assetColumn !== null && !$assetColumn['nullable']) {
                Schema::table('asset_order_perbaikan_detail', function (Blueprint $table): void {
                    $table->unsignedInteger('asset_id')->nullable()->change();
                });
            }

            $hasBarangForeignKey = collect(Schema::getForeignKeys('asset_order_perbaikan_detail'))
                ->contains(fn (array $foreignKey): bool => ($foreignKey['name'] ?? null) === 'fk_asset_order_detail_barang');
            if (Schema::hasColumn('asset_order_perbaikan_detail', 'barang_id') && !$hasBarangForeignKey) {
                Schema::table('asset_order_perbaikan_detail', function (Blueprint $table): void {
                    $table->foreign('barang_id', 'fk_asset_order_detail_barang')
                        ->references('id')->on('barang')->restrictOnDelete();
                });
            }

            if (Schema::hasColumn('asset_order_perbaikan_detail', 'barang_id')) {
                foreach (DB::table('asset_order_perbaikan_detail')->whereNull('barang_id')->whereNotNull('asset_id')->get(['id', 'asset_id']) as $detail) {
                    $barangId = DB::table('asset')->where('id', $detail->asset_id)->value('barang_id');
                    if ($barangId !== null) {
                        DB::table('asset_order_perbaikan_detail')->where('id', $detail->id)->update(['barang_id' => $barangId]);
                    }
                }
            }
        }

        if (!Schema::hasTable('asset_order_perbaikan_foto')) {
            Schema::create('asset_order_perbaikan_foto', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('asset_order_perbaikan_id')->index();
                $table->integer('uploaded_by_id')->nullable()->index();
                $table->string('path', 255);
                $table->string('original_name', 255)->nullable();
                $table->string('mime_type', 150)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->timestamps();
                $table->foreign('asset_order_perbaikan_id', 'fk_asset_order_photo_order')
                    ->references('id')->on('asset_order_perbaikan')->cascadeOnDelete();
                $table->foreign('uploaded_by_id', 'fk_asset_order_photo_user')
                    ->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('asset_order_perbaikan_foto') && DB::table('asset_order_perbaikan_foto')->exists()) {
            throw new RuntimeException('Rollback ditolak karena order sudah memiliki foto lampiran.');
        }
        if (Schema::hasTable('asset_order_perbaikan_detail')
            && DB::table('asset_order_perbaikan_detail')->whereNull('asset_id')->exists()) {
            throw new RuntimeException('Rollback ditolak karena ada order yang memakai barang tanpa asset.');
        }
        if (Schema::hasTable('asset_order_perbaikan')
            && DB::table('asset_order_perbaikan')->whereNotNull('judul')->exists()) {
            throw new RuntimeException('Rollback ditolak karena judul order sudah digunakan.');
        }

        Schema::dropIfExists('asset_order_perbaikan_foto');

        if (Schema::hasColumn('asset_order_perbaikan_detail', 'barang_id')) {
            Schema::table('asset_order_perbaikan_detail', function (Blueprint $table): void {
                $table->dropForeign('fk_asset_order_detail_barang');
                $table->dropColumn('barang_id');
                $table->unsignedInteger('asset_id')->nullable(false)->change();
            });
        }

        if (Schema::hasColumn('asset_order_perbaikan', 'judul')) {
            Schema::table('asset_order_perbaikan', function (Blueprint $table): void {
                $table->dropColumn('judul');
            });
        }
    }
};
