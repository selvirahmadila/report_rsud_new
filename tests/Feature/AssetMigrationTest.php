<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AssetMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
    }

    public function test_legacy_physical_fields_are_moved_to_an_individual_asset_and_can_be_restored(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
        });
        Schema::create('ruangan', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('nama_ruangan');
        });
        Schema::create('barang', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kode_barang')->unique();
            $table->string('nama_barang');
            $table->string('merek')->nullable();
            $table->string('model')->nullable();
            $table->string('nomor_seri')->nullable();
            $table->text('spesifikasi')->nullable();
            $table->integer('ruangan_id')->nullable();
            $table->integer('penanggung_jawab_id')->nullable();
            $table->string('kondisi')->default('baik');
            $table->date('tanggal_perolehan')->nullable();
            $table->decimal('harga_perolehan', 15, 2)->nullable();
            $table->string('sumber_dana')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        DB::table('users')->insert(['id' => 34]);
        DB::table('barang')->insert([
            'id' => 251,
            'kode_barang' => 'RSUD-MASTER-244',
            'nama_barang' => 'AC central/AHU',
            'kondisi' => 'rusak',
            'penanggung_jawab_id' => 34,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_10_000002_split_master_items_from_assets.php');
        $migration->up();

        $this->assertDatabaseHas('assets', [
            'kode_asset' => 'LEGACY-RSUD-MASTER-244',
            'legacy_barang_id' => 251,
            'barang_id' => 251,
            'kondisi' => 'rusak',
            'penanggung_jawab_id' => 34,
        ]);
        $this->assertDatabaseHas('barang', ['id' => 251, 'kondisi' => 'baik', 'penanggung_jawab_id' => null]);

        $migration->down();

        $this->assertDatabaseHas('barang', ['id' => 251, 'kondisi' => 'rusak', 'penanggung_jawab_id' => 34]);
        $this->assertFalse(Schema::hasTable('assets'));
    }
}
