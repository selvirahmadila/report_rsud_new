<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, string> */
    private array $tables = [
        'asset_order_perbaikan' => 'barang_order_perbaikan',
        'asset_order_perbaikan_detail' => 'barang_order_perbaikan_detail',
        'asset_order_perbaikan_foto' => 'barang_order_perbaikan_foto',
        'asset_order_perbaikan_riwayat' => 'barang_order_perbaikan_riwayat',
        'asset_perbaikan' => 'barang_perbaikan',
        'asset_perbaikan_detail' => 'barang_perbaikan_detail',
        'asset_perbaikan_riwayat' => 'barang_perbaikan_riwayat',
        'asset_perbaikan_histori_lama' => 'barang_perbaikan_histori_lama',
    ];

    /** @var array<string, array<string, string>> */
    private array $columns = [
        'barang_order_perbaikan_detail' => ['asset_order_perbaikan_id' => 'barang_order_perbaikan_id'],
        'barang_order_perbaikan_foto' => ['asset_order_perbaikan_id' => 'barang_order_perbaikan_id'],
        'barang_order_perbaikan_riwayat' => ['asset_order_perbaikan_id' => 'barang_order_perbaikan_id'],
        'barang_perbaikan' => ['asset_order_perbaikan_id' => 'barang_order_perbaikan_id'],
        'barang_perbaikan_detail' => ['asset_perbaikan_id' => 'barang_perbaikan_id'],
        'barang_perbaikan_riwayat' => ['asset_perbaikan_id' => 'barang_perbaikan_id'],
    ];

    public function up(): void
    {
        $this->assertNoNameConflicts($this->tables);
        $this->renameTables($this->tables);
        $this->renameColumns($this->columns);
    }

    public function down(): void
    {
        $reverseColumns = [];
        foreach ($this->columns as $table => $columns) {
            $reverseColumns[$table] = array_flip($columns);
        }
        $this->renameColumns($reverseColumns);
        $this->renameTables(array_flip($this->tables));
    }

    /** @param array<string, string> $tables */
    private function assertNoNameConflicts(array $tables): void
    {
        foreach ($tables as $oldName => $newName) {
            if (Schema::hasTable($oldName) && Schema::hasTable($newName)) {
                throw new RuntimeException("Cannot rename {$oldName}: {$newName} already exists.");
            }
        }
    }

    /** @param array<string, string> $tables */
    private function renameTables(array $tables): void
    {
        foreach ($tables as $oldName => $newName) {
            if (Schema::hasTable($oldName) && !Schema::hasTable($newName)) {
                Schema::rename($oldName, $newName);
            }
        }
    }

    /** @param array<string, array<string, string>> $columnsByTable */
    private function renameColumns(array $columnsByTable): void
    {
        foreach ($columnsByTable as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $oldName => $newName) {
                if (Schema::hasColumn($table, $oldName) && !Schema::hasColumn($table, $newName)) {
                    Schema::table($table, function (Blueprint $blueprint) use ($oldName, $newName): void {
                        $blueprint->renameColumn($oldName, $newName);
                    });
                }
            }
        }
    }
};
