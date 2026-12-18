<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('barang') || !Schema::hasColumn('barang', 'kode_barang')) {
            return;
        }

        $index = collect(Schema::getIndexes('barang'))
            ->first(fn (array $index): bool => ($index['columns'] ?? []) === ['kode_barang'] && ($index['unique'] ?? false));

        if ($index !== null) {
            Schema::table('barang', function (Blueprint $table) use ($index): void {
                $table->dropUnique($index['name']);
            });
        }

        Schema::table('barang', function (Blueprint $table): void {
            $table->dropColumn('kode_barang');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('barang') && !Schema::hasColumn('barang', 'kode_barang')) {
            Schema::table('barang', function (Blueprint $table): void {
                $table->string('kode_barang', 50)->nullable();
            });
        }
    }
};
