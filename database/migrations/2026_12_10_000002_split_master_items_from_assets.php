<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_ASSET_FIELDS = [
        'merek',
        'model',
        'nomor_seri',
        'ruangan_id',
        'penanggung_jawab_id',
        'kondisi',
        'tanggal_perolehan',
        'harga_perolehan',
        'sumber_dana',
        'catatan',
    ];

    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table): void {
            $table->string('satuan', 30)->default('unit');
            $table->text('keterangan')->nullable();
        });

        Schema::create('assets', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kode_asset', 120)->unique();
            $table->unsignedInteger('barang_id')->index();
            $table->unsignedInteger('legacy_barang_id')->nullable()->unique();
            $table->string('merek', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('nomor_seri', 150)->nullable();
            $table->date('tanggal_perolehan')->nullable();
            $table->decimal('harga_perolehan', 15, 2)->nullable();
            $table->string('sumber_dana', 150)->nullable();
            $table->integer('ruangan_id')->nullable()->index();
            $table->integer('penanggung_jawab_id')->nullable()->index();
            $table->string('kondisi', 30)->default('baik')->index();
            $table->string('status', 30)->default('aktif')->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->foreign('barang_id')->references('id')->on('barang')->restrictOnDelete();
            $table->foreign('legacy_barang_id')->references('id')->on('barang')->restrictOnDelete();
            $table->foreign('ruangan_id')->references('id')->on('ruangan')->restrictOnDelete();
            $table->foreign('penanggung_jawab_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('legacy_barang_asset_data', function (Blueprint $table): void {
            $table->unsignedInteger('barang_id')->primary();
            $table->string('merek', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('nomor_seri', 150)->nullable();
            $table->integer('ruangan_id')->nullable();
            $table->integer('penanggung_jawab_id')->nullable();
            $table->string('kondisi', 30)->nullable();
            $table->date('tanggal_perolehan')->nullable();
            $table->decimal('harga_perolehan', 15, 2)->nullable();
            $table->string('sumber_dana', 150)->nullable();
            $table->text('catatan')->nullable();
            $table->foreign('barang_id')->references('id')->on('barang')->cascadeOnDelete();
        });

        Schema::create('mutasi_assets', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('asset_id')->index();
            $table->integer('dari_ruangan_id')->nullable()->index();
            $table->integer('ke_ruangan_id')->index();
            $table->timestamp('tanggal_mutasi');
            $table->text('keterangan')->nullable();
            $table->integer('diubah_oleh_id');
            $table->timestamps();
            $table->foreign('asset_id')->references('id')->on('assets')->restrictOnDelete();
            $table->foreign('dari_ruangan_id')->references('id')->on('ruangan')->restrictOnDelete();
            $table->foreign('ke_ruangan_id')->references('id')->on('ruangan')->restrictOnDelete();
            $table->foreign('diubah_oleh_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::create('pemusnahan_assets', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('asset_id')->unique();
            $table->date('tanggal_pemusnahan');
            $table->string('alasan', 255);
            $table->text('keterangan')->nullable();
            $table->integer('dicatat_oleh_id');
            $table->timestamps();
            $table->foreign('asset_id')->references('id')->on('assets')->restrictOnDelete();
            $table->foreign('dicatat_oleh_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::create('order_perbaikan', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('asset_id')->index();
            $table->integer('pelapor_id')->index();
            $table->integer('ditangani_oleh_id')->nullable()->index();
            $table->string('status', 30)->default('menunggu')->index();
            $table->text('deskripsi_kerusakan');
            $table->timestamp('tanggal_pengajuan');
            $table->timestamp('tanggal_selesai')->nullable();
            $table->timestamps();
            $table->foreign('asset_id')->references('id')->on('assets')->restrictOnDelete();
            $table->foreign('pelapor_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('ditangani_oleh_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('perbaikan_assets', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_perbaikan_id')->index();
            $table->integer('dicatat_oleh_id')->index();
            $table->text('tindakan_perbaikan');
            $table->timestamp('tanggal_perbaikan')->nullable();
            $table->decimal('biaya', 15, 2)->nullable();
            $table->text('hasil_perbaikan')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->foreign('order_perbaikan_id')->references('id')->on('order_perbaikan')->restrictOnDelete();
            $table->foreign('dicatat_oleh_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::create('maintenance_order_histories', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('order_perbaikan_id')->index();
            $table->integer('changed_by_id')->index();
            $table->string('status', 30);
            $table->text('keterangan')->nullable();
            $table->timestamp('created_at');
            $table->foreign('order_perbaikan_id')->references('id')->on('order_perbaikan')->restrictOnDelete();
            $table->foreign('changed_by_id')->references('id')->on('users')->restrictOnDelete();
        });

        $legacyRows = DB::table('barang')
            ->whereNotNull('merek')
            ->orWhereNotNull('model')
            ->orWhereNotNull('nomor_seri')
            ->orWhereNotNull('ruangan_id')
            ->orWhereNotNull('penanggung_jawab_id')
            ->orWhereNotNull('tanggal_perolehan')
            ->orWhereNotNull('harga_perolehan')
            ->orWhereNotNull('sumber_dana')
            ->orWhereNotNull('catatan')
            ->orWhere('kondisi', '!=', 'baik')
            ->get();

        DB::transaction(function () use ($legacyRows): void {
            foreach ($legacyRows as $item) {
                $assetFields = [];
                foreach (self::LEGACY_ASSET_FIELDS as $field) {
                    $assetFields[$field] = $item->{$field};
                }

                DB::table('legacy_barang_asset_data')->insert([
                    'barang_id' => $item->id,
                    ...$assetFields,
                ]);

                DB::table('assets')->insert([
                    'kode_asset' => 'LEGACY-' . $item->kode_barang,
                    'barang_id' => $item->id,
                    'legacy_barang_id' => $item->id,
                    'merek' => $item->merek,
                    'model' => $item->model,
                    'nomor_seri' => $item->nomor_seri,
                    'tanggal_perolehan' => $item->tanggal_perolehan,
                    'harga_perolehan' => $item->harga_perolehan,
                    'sumber_dana' => $item->sumber_dana,
                    'ruangan_id' => $item->ruangan_id,
                    'penanggung_jawab_id' => $item->penanggung_jawab_id,
                    'kondisi' => $item->kondisi,
                    'status' => 'aktif',
                    'catatan' => $item->catatan,
                    'created_at' => $item->created_at ?? now(),
                    'updated_at' => $item->updated_at ?? now(),
                ]);

                DB::table('barang')->where('id', $item->id)->update([
                    'merek' => null,
                    'model' => null,
                    'nomor_seri' => null,
                    'ruangan_id' => null,
                    'penanggung_jawab_id' => null,
                    'kondisi' => 'baik',
                    'tanggal_perolehan' => null,
                    'harga_perolehan' => null,
                    'sumber_dana' => null,
                    'catatan' => null,
                ]);
            }
        });
    }

    public function down(): void
    {
        $hasOperationalData = DB::table('assets')->whereNull('legacy_barang_id')->exists()
            || DB::table('mutasi_assets')->exists()
            || DB::table('pemusnahan_assets')->exists()
            || DB::table('order_perbaikan')->exists()
            || DB::table('perbaikan_assets')->exists()
            || DB::table('maintenance_order_histories')->exists();

        if ($hasOperationalData) {
            throw new \RuntimeException('Migration asset tidak dapat di-rollback karena sudah berisi data operasional.');
        }

        DB::transaction(function (): void {
            foreach (DB::table('legacy_barang_asset_data')->get() as $legacyData) {
                $assetFields = [];
                foreach (self::LEGACY_ASSET_FIELDS as $field) {
                    $assetFields[$field] = $legacyData->{$field};
                }

                DB::table('barang')->where('id', $legacyData->barang_id)->update($assetFields);
            }
        });

        Schema::dropIfExists('maintenance_order_histories');
        Schema::dropIfExists('perbaikan_assets');
        Schema::dropIfExists('order_perbaikan');
        Schema::dropIfExists('pemusnahan_assets');
        Schema::dropIfExists('mutasi_assets');
        Schema::dropIfExists('legacy_barang_asset_data');
        Schema::dropIfExists('assets');

        Schema::table('barang', function (Blueprint $table): void {
            $table->dropColumn(['satuan', 'keterangan']);
        });
    }
};
