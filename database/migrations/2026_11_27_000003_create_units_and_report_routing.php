<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nama_unit', 150)->unique();
            $table->string('kode_unit', 50)->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedInteger('unit_id')->nullable()->index();
            $table->boolean('can_handle_reports')->default(false);
        });

        Schema::table('reports', function (Blueprint $table): void {
            $table->unsignedInteger('ruangan_id')->nullable()->index();
            $table->unsignedInteger('unit_tujuan_id')->nullable()->index();
            $table->integer('penindak_id')->nullable()->index();
        });

        Schema::create('ruangan_unit_routes', function (Blueprint $table): void {
            $table->id();
            $table->integer('ruangan_id')->unique();
            $table->unsignedInteger('unit_id')->index();
            $table->timestamps();
        });

        Schema::create('report_type_unit_routes', function (Blueprint $table): void {
            $table->id();
            $table->enum('jenis_laporan', ['pelayanan', 'infrastruktur'])->unique();
            $table->unsignedInteger('unit_id')->index();
            $table->timestamps();
        });

        Schema::create('report_actions', function (Blueprint $table): void {
            $table->id();
            $table->integer('report_id')->index();
            $table->integer('user_id')->index();
            $table->enum('aksi', ['diambil', 'catatan', 'status', 'diarahkan'])->index();
            $table->enum('status', ['menunggu', 'diproses', 'selesai', 'dibatalkan'])->nullable();
            $table->text('catatan')->nullable();
            $table->string('foto', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_actions');
        Schema::dropIfExists('report_type_unit_routes');
        Schema::dropIfExists('ruangan_unit_routes');

        Schema::table('reports', function (Blueprint $table): void {
            $table->dropIndex('reports_ruangan_id_index');
            $table->dropIndex('reports_unit_tujuan_id_index');
            $table->dropIndex('reports_penindak_id_index');
            $table->dropColumn(['ruangan_id', 'unit_tujuan_id', 'penindak_id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_unit_id_index');
            $table->dropColumn(['unit_id', 'can_handle_reports']);
        });

        Schema::dropIfExists('units');
    }
};
