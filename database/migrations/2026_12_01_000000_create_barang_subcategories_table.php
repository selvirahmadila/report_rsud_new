<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subkategori_barang', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('kategori_id')->index();
            $table->string('nama_subkategori', 150);
            $table->timestamps();
            $table->unique(['kategori_id', 'nama_subkategori'], 'subkategori_kategori_nama_unique');
        });

        Schema::table('barang', function (Blueprint $table): void {
            $table->unsignedInteger('subkategori_id')->nullable()->after('kategori_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table): void {
            $table->dropIndex('barang_subkategori_id_index');
            $table->dropColumn('subkategori_id');
        });

        Schema::dropIfExists('subkategori_barang');
    }
};
