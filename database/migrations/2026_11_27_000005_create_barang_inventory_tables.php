<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_barang', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nama_kategori', 100)->unique();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('barang', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kode_barang', 50)->unique();
            $table->string('nama_barang', 150);
            $table->unsignedInteger('kategori_id')->index();
            $table->string('merek', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('nomor_seri', 150)->nullable();
            $table->text('spesifikasi')->nullable();
            $table->integer('ruangan_id')->nullable()->index();
            $table->integer('penanggung_jawab_id')->nullable()->index();
            $table->enum('kondisi', ['baik', 'rusak', 'dalam_perbaikan', 'tidak_aktif'])->default('baik')->index();
            $table->date('tanggal_perolehan')->nullable();
            $table->decimal('harga_perolehan', 15, 2)->nullable();
            $table->string('sumber_dana', 150)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('histori_letak_barang', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('barang_id')->index();
            $table->integer('dari_ruangan_id')->nullable()->index();
            $table->integer('ke_ruangan_id')->nullable()->index();
            $table->integer('diubah_oleh_id')->nullable()->index();
            $table->timestamp('tanggal_pindah')->useCurrent();
            $table->text('catatan')->nullable();
        });

        Schema::create('histori_perbaikan_barang', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('barang_id')->index();
            $table->integer('report_id')->nullable()->index();
            $table->integer('dicatat_oleh_id')->nullable()->index();
            $table->integer('penanggung_jawab_id')->nullable()->index();
            $table->text('deskripsi_kerusakan');
            $table->enum('status', ['dilaporkan', 'dalam_perbaikan', 'selesai', 'tidak_dapat_diperbaiki'])->default('dilaporkan')->index();
            $table->timestamp('tanggal_lapor')->useCurrent();
            $table->timestamp('tanggal_perbaikan')->nullable();
            $table->decimal('biaya_perbaikan', 15, 2)->default(0);
            $table->string('sumber_dana', 150)->nullable();
            $table->string('penyedia_jasa', 150)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::table('reports', function (Blueprint $table): void {
            $table->unsignedInteger('barang_id')->nullable()->after('ruangan_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->dropIndex('reports_barang_id_index');
            $table->dropColumn('barang_id');
        });

        Schema::dropIfExists('histori_perbaikan_barang');
        Schema::dropIfExists('histori_letak_barang');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('kategori_barang');
    }
};
