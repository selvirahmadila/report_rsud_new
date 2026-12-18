<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ASSET_DETAIL_FIELDS = [
        'merek', 'model', 'nomor_seri', 'tanggal_perolehan', 'harga_perolehan', 'sumber_dana', 'catatan',
    ];

    public function up(): void
    {
        $this->renameCategoryTables();
        $this->normalizeMenuPermissions();
        $this->normalizeAssets();
        $this->normalizeAssetProcesses();
        $this->archiveLegacyHistoryTables();
        $this->addCoreForeignKeys();
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini merapikan dan memetakan ulang data lama. Rollback otomatis dinonaktifkan untuk mencegah hilangnya relasi atau riwayat.');
    }

    private function renameCategoryTables(): void
    {
        if (Schema::hasTable('kategori_barang') && !Schema::hasTable('barang_kategori')) {
            Schema::rename('kategori_barang', 'barang_kategori');
        }
        if (Schema::hasTable('subkategori_barang') && !Schema::hasTable('barang_kategori_detail')) {
            Schema::rename('subkategori_barang', 'barang_kategori_detail');
        }

        if (Schema::hasColumn('barang', 'kategori_id')) {
            Schema::table('barang', function (Blueprint $table): void {
                $table->renameColumn('kategori_id', 'barang_kategori_id');
            });
        }
        if (Schema::hasColumn('barang', 'subkategori_id')) {
            Schema::table('barang', function (Blueprint $table): void {
                $table->renameColumn('subkategori_id', 'barang_kategori_detail_id');
            });
        }
        if (Schema::hasColumn('barang_kategori_detail', 'kategori_id')) {
            Schema::table('barang_kategori_detail', function (Blueprint $table): void {
                $table->renameColumn('kategori_id', 'barang_kategori_id');
            });
        }
    }

    private function normalizeMenuPermissions(): void
    {
        if (!Schema::hasTable('menus')) {
            Schema::create('menus', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('menu_key', 100)->unique();
                $table->string('group_name', 50);
                $table->string('label', 100);
                $table->string('description', 255)->nullable();
                $table->string('route_name', 120)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $menuRows = [];
        $sortOrder = 1;
        foreach (config('permissions', []) as $groupName => $group) {
            foreach ($group['menus'] as $menuKey => $menu) {
                $menuRows[] = [
                    'menu_key' => $menuKey,
                    'group_name' => $group['label'] ?? $groupName,
                    'label' => $menu['label'],
                    'description' => $menu['description'] ?? null,
                    'route_name' => $menu['route'] ?? null,
                    'sort_order' => $sortOrder++,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        if ($menuRows !== []) {
            DB::table('menus')->insertOrIgnore($menuRows);
        }

        if (!Schema::hasTable('menu_permissions')) {
            Schema::create('menu_permissions', function (Blueprint $table): void {
                $table->unsignedInteger('menu_id');
                $table->unsignedInteger('permission_id');
                $table->primary(['menu_id', 'permission_id'], 'pk_menu_permissions');
                $table->foreign('menu_id', 'fk_menu_permissions_menu')->references('id')->on('menus')->cascadeOnDelete();
                $table->foreign('permission_id', 'fk_menu_permissions_permission')->references('id')->on('permissions')->cascadeOnDelete();
            });
        }

        $menuIds = DB::table('menus')->pluck('id', 'menu_key');
        $permissionIds = DB::table('permissions')->pluck('id', 'permission_key');
        foreach ($permissionIds as $permissionKey => $permissionId) {
            if ($menuIds->has($permissionKey)) {
                DB::table('menu_permissions')->insertOrIgnore([
                    'menu_id' => $menuIds[$permissionKey],
                    'permission_id' => $permissionId,
                ]);
            }
        }

        $userPermissionTable = Schema::hasTable('user_menu_permissions') ? 'user_menu_permissions' : 'user_permissions';
        if (!Schema::hasTable($userPermissionTable)) {
            throw new RuntimeException('Tabel hak akses pengguna tidak ditemukan.');
        }
        if (!Schema::hasColumn($userPermissionTable, 'menu_id')) {
            Schema::table($userPermissionTable, function (Blueprint $table): void {
                $table->unsignedInteger('menu_id')->nullable();
            });
        }

        $menuPermissionMap = DB::table('menus')
            ->join('menu_permissions', 'menus.id', '=', 'menu_permissions.menu_id')
            ->join('permissions', 'permissions.id', '=', 'menu_permissions.permission_id')
            ->pluck('menus.id', 'permissions.id');
        foreach (DB::table($userPermissionTable)->whereNull('menu_id')->get(['user_id', 'permission_id']) as $grant) {
            $menuId = $menuPermissionMap[$grant->permission_id] ?? null;
            if ($menuId !== null) {
                DB::table($userPermissionTable)
                    ->where('user_id', $grant->user_id)
                    ->where('permission_id', $grant->permission_id)
                    ->update(['menu_id' => $menuId]);
            }
        }

        if (Schema::hasColumn($userPermissionTable, 'menu_id')) {
            $primary = collect(Schema::getIndexes($userPermissionTable))->firstWhere('primary', true);
            $primaryColumns = $primary['columns'] ?? [];
            if ($primaryColumns !== ['user_id', 'menu_id', 'permission_id']) {
                if ($primary !== null) {
                    $hasUserIdIndex = collect(Schema::getIndexes($userPermissionTable))
                        ->contains(fn (array $index): bool => ($index['columns'] ?? []) === ['user_id']);
                    if (!$hasUserIdIndex) {
                        Schema::table($userPermissionTable, function (Blueprint $table): void {
                            $table->index('user_id', 'idx_user_permissions_user');
                        });
                    }
                    DB::statement('ALTER TABLE `' . $userPermissionTable . '` DROP PRIMARY KEY');
                }
                DB::statement('ALTER TABLE `' . $userPermissionTable . '` ADD PRIMARY KEY (`user_id`, `menu_id`, `permission_id`)');
                if ($primary !== null && collect(Schema::getIndexes($userPermissionTable))->contains(fn (array $index): bool => ($index['name'] ?? null) === 'idx_user_permissions_user')) {
                    Schema::table($userPermissionTable, function (Blueprint $table): void {
                        $table->dropIndex('idx_user_permissions_user');
                    });
                }
            }

            $hasMenuPermissionForeignKey = collect(Schema::getForeignKeys($userPermissionTable))
                ->contains(fn (array $foreignKey): bool => ($foreignKey['name'] ?? null) === 'fk_user_menu_permissions_menu_permission');
            if (!$hasMenuPermissionForeignKey) {
                Schema::table($userPermissionTable, function (Blueprint $table): void {
                    $table->foreign(['menu_id', 'permission_id'], 'fk_user_menu_permissions_menu_permission')
                        ->references(['menu_id', 'permission_id'])->on('menu_permissions')->cascadeOnDelete();
                });
            }
            if ($userPermissionTable === 'user_permissions' && !Schema::hasTable('user_menu_permissions')) {
                Schema::rename('user_permissions', 'user_menu_permissions');
            }
        }

        if (Schema::hasTable('legacy_user_roles') && !Schema::hasTable('arsip_peran_pengguna')) {
            Schema::rename('legacy_user_roles', 'arsip_peran_pengguna');
        }
    }

    private function normalizeAssets(): void
    {
        if (Schema::hasTable('assets') && !Schema::hasTable('asset')) {
            Schema::rename('assets', 'asset');
        }

        if (!Schema::hasTable('asset_detail')) {
            Schema::create('asset_detail', function (Blueprint $table): void {
                $table->unsignedInteger('asset_id')->primary();
                $table->string('merek', 100)->nullable();
                $table->string('model', 100)->nullable();
                $table->string('nomor_seri', 150)->nullable();
                $table->date('tanggal_perolehan')->nullable();
                $table->decimal('harga_perolehan', 15, 2)->nullable();
                $table->string('sumber_dana', 150)->nullable();
                $table->text('catatan')->nullable();
                $table->timestamps();
                $table->foreign('asset_id', 'fk_asset_detail_asset')->references('id')->on('asset')->cascadeOnDelete();
            });
        }

        if (Schema::hasColumn('asset', 'merek')) {
            $detailColumns = ['id', ...self::ASSET_DETAIL_FIELDS, 'created_at', 'updated_at'];
            foreach (DB::table('asset')->get($detailColumns) as $asset) {
                DB::table('asset_detail')->updateOrInsert(
                    ['asset_id' => $asset->id],
                    [
                        'merek' => $asset->merek,
                        'model' => $asset->model,
                        'nomor_seri' => $asset->nomor_seri,
                        'tanggal_perolehan' => $asset->tanggal_perolehan,
                        'harga_perolehan' => $asset->harga_perolehan,
                        'sumber_dana' => $asset->sumber_dana,
                        'catatan' => $asset->catatan,
                        'created_at' => $asset->created_at ?? now(),
                        'updated_at' => $asset->updated_at ?? now(),
                    ],
                );
            }

            Schema::table('asset', function (Blueprint $table): void {
                $table->dropColumn(self::ASSET_DETAIL_FIELDS);
            });
        }

        if (Schema::hasTable('legacy_barang_asset_data') && !Schema::hasTable('arsip_barang_asset_lama')) {
            Schema::rename('legacy_barang_asset_data', 'arsip_barang_asset_lama');
        }

        $legacyBarangColumns = array_values(array_unique(['merek', 'model', 'nomor_seri', 'ruangan_id', 'penanggung_jawab_id', 'kondisi', ...self::ASSET_DETAIL_FIELDS]));
        if (Schema::hasTable('arsip_barang_asset_lama')
            && collect($legacyBarangColumns)->every(static fn (string $column): bool => Schema::hasColumn('barang', $column))) {
            foreach (DB::table('barang')->get(['id', ...$legacyBarangColumns]) as $barang) {
                DB::table('arsip_barang_asset_lama')->insertOrIgnore([
                    'barang_id' => $barang->id,
                        'merek' => $barang->merek,
                        'model' => $barang->model,
                        'nomor_seri' => $barang->nomor_seri,
                        'ruangan_id' => $barang->ruangan_id,
                        'penanggung_jawab_id' => $barang->penanggung_jawab_id,
                        'kondisi' => $barang->kondisi,
                        'tanggal_perolehan' => $barang->tanggal_perolehan,
                        'harga_perolehan' => $barang->harga_perolehan,
                        'sumber_dana' => $barang->sumber_dana,
                        'catatan' => $barang->catatan,
                ]);
            }
        }

        $columnsToDrop = array_values(array_filter($legacyBarangColumns, static fn (string $column): bool => Schema::hasColumn('barang', $column)));
        if ($columnsToDrop !== []) {
            Schema::table('barang', static function (Blueprint $table) use ($columnsToDrop): void {
                $table->dropColumn($columnsToDrop);
            });
        }
    }

    private function normalizeAssetProcesses(): void
    {
        if (Schema::hasTable('mutasi_assets') && !Schema::hasTable('asset_mutasi')) {
            Schema::rename('mutasi_assets', 'asset_mutasi');
        }
        if (Schema::hasTable('asset_mutasi') && !Schema::hasTable('asset_mutasi_detail')) {
            Schema::create('asset_mutasi_detail', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('asset_mutasi_id')->index();
                $table->unsignedInteger('asset_id')->index();
                $table->integer('dari_ruangan_id')->nullable()->index();
                $table->integer('ke_ruangan_id')->index();
                $table->timestamps();
                $table->unique(['asset_mutasi_id', 'asset_id'], 'uq_asset_mutasi_detail');
                $table->foreign('asset_mutasi_id', 'fk_asset_mutasi_detail_header')->references('id')->on('asset_mutasi')->cascadeOnDelete();
                $table->foreign('asset_id', 'fk_asset_mutasi_detail_asset')->references('id')->on('asset')->restrictOnDelete();
                $table->foreign('dari_ruangan_id', 'fk_asset_mutasi_detail_from_room')->references('id')->on('ruangan')->restrictOnDelete();
                $table->foreign('ke_ruangan_id', 'fk_asset_mutasi_detail_to_room')->references('id')->on('ruangan')->restrictOnDelete();
            });
            Schema::create('asset_mutasi_riwayat', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('asset_mutasi_id')->index();
                $table->integer('user_id')->nullable()->index();
                $table->string('status', 30);
                $table->text('catatan')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('asset_mutasi_id', 'fk_asset_mutasi_history_header')->references('id')->on('asset_mutasi')->cascadeOnDelete();
                $table->foreign('user_id', 'fk_asset_mutasi_history_user')->references('id')->on('users')->nullOnDelete();
            });
            Schema::table('asset_mutasi', function (Blueprint $table): void {
                $table->string('status', 30)->default('diajukan')->index();
                $table->integer('diajukan_oleh_id')->nullable()->index();
                $table->integer('disetujui_oleh_id')->nullable()->index();
                $table->timestamp('tanggal_pengajuan')->nullable();
                $table->timestamp('tanggal_persetujuan')->nullable();
                $table->timestamp('tanggal_selesai')->nullable();
                $table->foreign('diajukan_oleh_id', 'fk_asset_mutasi_requester')->references('id')->on('users')->nullOnDelete();
                $table->foreign('disetujui_oleh_id', 'fk_asset_mutasi_approver')->references('id')->on('users')->nullOnDelete();
            });
            $this->moveMutationRowsToDetails();
            Schema::table('asset_mutasi', function (Blueprint $table): void {
                $table->dropForeign('mutasi_assets_asset_id_foreign');
                $table->dropForeign('mutasi_assets_dari_ruangan_id_foreign');
                $table->dropForeign('mutasi_assets_ke_ruangan_id_foreign');
                $table->dropForeign('mutasi_assets_diubah_oleh_id_foreign');
            });
            $this->dropMovedColumns('asset_mutasi', ['asset_id', 'dari_ruangan_id', 'ke_ruangan_id', 'tanggal_mutasi', 'diubah_oleh_id']);
        }

        if (Schema::hasTable('pemusnahan_assets') && !Schema::hasTable('asset_pemusnahan')) {
            Schema::rename('pemusnahan_assets', 'asset_pemusnahan');
        }
        if (Schema::hasTable('asset_pemusnahan') && !Schema::hasTable('asset_pemusnahan_detail')) {
            Schema::create('asset_pemusnahan_detail', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('asset_pemusnahan_id')->index();
                $table->unsignedInteger('asset_id')->index();
                $table->timestamps();
                $table->unique(['asset_pemusnahan_id', 'asset_id'], 'uq_asset_pemusnahan_detail');
                $table->foreign('asset_pemusnahan_id', 'fk_asset_pemusnahan_detail_header')->references('id')->on('asset_pemusnahan')->cascadeOnDelete();
                $table->foreign('asset_id', 'fk_asset_pemusnahan_detail_asset')->references('id')->on('asset')->restrictOnDelete();
            });
            Schema::create('asset_pemusnahan_riwayat', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('asset_pemusnahan_id')->index();
                $table->integer('user_id')->nullable()->index();
                $table->string('status', 30);
                $table->text('catatan')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('asset_pemusnahan_id', 'fk_asset_disposal_history_header')->references('id')->on('asset_pemusnahan')->cascadeOnDelete();
                $table->foreign('user_id', 'fk_asset_disposal_history_user')->references('id')->on('users')->nullOnDelete();
            });
            Schema::table('asset_pemusnahan', function (Blueprint $table): void {
                $table->string('status', 30)->default('diajukan')->index();
                $table->integer('diajukan_oleh_id')->nullable()->index();
                $table->integer('disetujui_oleh_id')->nullable()->index();
                $table->timestamp('tanggal_pengajuan')->nullable();
                $table->timestamp('tanggal_persetujuan')->nullable();
                $table->timestamp('tanggal_selesai')->nullable();
                $table->foreign('diajukan_oleh_id', 'fk_asset_disposal_requester')->references('id')->on('users')->nullOnDelete();
                $table->foreign('disetujui_oleh_id', 'fk_asset_disposal_approver')->references('id')->on('users')->nullOnDelete();
            });
            $this->moveDisposalRowsToDetails();
            Schema::table('asset_pemusnahan', function (Blueprint $table): void {
                $table->dropForeign('pemusnahan_assets_asset_id_foreign');
                $table->dropForeign('pemusnahan_assets_dicatat_oleh_id_foreign');
            });
            $this->dropMovedColumns('asset_pemusnahan', ['asset_id', 'tanggal_pemusnahan', 'dicatat_oleh_id']);
        }

        if (Schema::hasTable('order_perbaikan') && !Schema::hasTable('asset_order_perbaikan')) {
            Schema::rename('order_perbaikan', 'asset_order_perbaikan');
        }
        if (Schema::hasTable('asset_order_perbaikan') && !Schema::hasTable('asset_order_perbaikan_detail')) {
            Schema::create('asset_order_perbaikan_detail', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('asset_order_perbaikan_id')->index();
                $table->unsignedInteger('asset_id')->index();
                $table->text('deskripsi_kerusakan');
                $table->timestamps();
                $table->foreign('asset_order_perbaikan_id', 'fk_asset_order_detail_header')->references('id')->on('asset_order_perbaikan')->cascadeOnDelete();
                $table->foreign('asset_id', 'fk_asset_order_detail_asset')->references('id')->on('asset')->restrictOnDelete();
            });
            $this->moveOrderRowsToDetails();
            Schema::table('asset_order_perbaikan', function (Blueprint $table): void {
                $table->dropForeign('order_perbaikan_asset_id_foreign');
                $table->dropForeign('order_perbaikan_pelapor_id_foreign');
                $table->dropForeign('order_perbaikan_ditangani_oleh_id_foreign');
            });
            $this->dropMovedColumns('asset_order_perbaikan', ['asset_id', 'deskripsi_kerusakan']);
        }

        if (Schema::hasTable('maintenance_order_histories') && !Schema::hasTable('asset_order_perbaikan_riwayat')) {
            Schema::rename('maintenance_order_histories', 'asset_order_perbaikan_riwayat');
            Schema::table('asset_order_perbaikan_riwayat', function (Blueprint $table): void {
                $table->renameColumn('order_perbaikan_id', 'asset_order_perbaikan_id');
            });
        }

        if (Schema::hasTable('perbaikan_assets') && !Schema::hasTable('asset_perbaikan_lama')) {
            Schema::rename('perbaikan_assets', 'asset_perbaikan_lama');
        }

        if (!Schema::hasTable('asset_perbaikan')) {
            Schema::create('asset_perbaikan', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('asset_order_perbaikan_id')->index();
                $table->integer('teknisi_user_id')->index();
                $table->integer('ditugaskan_oleh_id')->index();
                $table->string('status', 30)->default('diproses')->index();
                $table->timestamp('tanggal_mulai')->nullable();
                $table->timestamp('tanggal_selesai')->nullable();
                $table->timestamps();
                $table->foreign('asset_order_perbaikan_id', 'fk_asset_perbaikan_order')->references('id')->on('asset_order_perbaikan')->restrictOnDelete();
                $table->foreign('teknisi_user_id', 'fk_asset_perbaikan_technician')->references('id')->on('users')->restrictOnDelete();
                $table->foreign('ditugaskan_oleh_id', 'fk_asset_perbaikan_assigner')->references('id')->on('users')->restrictOnDelete();
            });
        }
        if (!Schema::hasTable('asset_perbaikan_detail')) {
            Schema::create('asset_perbaikan_detail', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('asset_perbaikan_id')->index();
                $table->text('tindakan_perbaikan');
                $table->timestamp('tanggal_perbaikan')->nullable();
                $table->decimal('biaya', 15, 2)->nullable();
                $table->text('hasil_perbaikan')->nullable();
                $table->text('keterangan')->nullable();
                $table->timestamps();
                $table->foreign('asset_perbaikan_id', 'fk_asset_perbaikan_detail')->references('id')->on('asset_perbaikan')->cascadeOnDelete();
            });
        }
        if (!Schema::hasTable('asset_perbaikan_riwayat')) {
            Schema::create('asset_perbaikan_riwayat', function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('asset_perbaikan_id')->index();
                $table->integer('user_id')->nullable()->index();
                $table->string('status', 30);
                $table->text('catatan')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('asset_perbaikan_id', 'fk_asset_perbaikan_history')->references('id')->on('asset_perbaikan')->cascadeOnDelete();
                $table->foreign('user_id', 'fk_asset_perbaikan_history_user')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    private function moveMutationRowsToDetails(): void
    {
        foreach (DB::table('asset_mutasi')->get() as $row) {
            DB::table('asset_mutasi_detail')->insert([
                'asset_mutasi_id' => $row->id,
                'asset_id' => $row->asset_id,
                'dari_ruangan_id' => $row->dari_ruangan_id,
                'ke_ruangan_id' => $row->ke_ruangan_id,
                'created_at' => $row->created_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
            DB::table('asset_mutasi')->where('id', $row->id)->update([
                'status' => 'selesai',
                'diajukan_oleh_id' => $row->diubah_oleh_id,
                'tanggal_pengajuan' => $row->tanggal_mutasi,
                'tanggal_selesai' => $row->tanggal_mutasi,
            ]);
            DB::table('asset_mutasi_riwayat')->insert([
                'asset_mutasi_id' => $row->id,
                'user_id' => $row->diubah_oleh_id,
                'status' => 'selesai',
                'catatan' => 'Riwayat lama dipindahkan saat penataan database.',
                'created_at' => $row->tanggal_mutasi,
            ]);
        }
    }

    private function moveDisposalRowsToDetails(): void
    {
        foreach (DB::table('asset_pemusnahan')->get() as $row) {
            DB::table('asset_pemusnahan_detail')->insert([
                'asset_pemusnahan_id' => $row->id,
                'asset_id' => $row->asset_id,
                'created_at' => $row->created_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
            DB::table('asset_pemusnahan')->where('id', $row->id)->update([
                'status' => 'selesai',
                'diajukan_oleh_id' => $row->dicatat_oleh_id,
                'tanggal_pengajuan' => $row->tanggal_pemusnahan,
                'tanggal_selesai' => $row->tanggal_pemusnahan,
            ]);
            DB::table('asset_pemusnahan_riwayat')->insert([
                'asset_pemusnahan_id' => $row->id,
                'user_id' => $row->dicatat_oleh_id,
                'status' => 'selesai',
                'catatan' => 'Riwayat lama dipindahkan saat penataan database.',
                'created_at' => $row->tanggal_pemusnahan,
            ]);
        }
    }

    private function moveOrderRowsToDetails(): void
    {
        foreach (DB::table('asset_order_perbaikan')->get() as $row) {
            DB::table('asset_order_perbaikan_detail')->insert([
                'asset_order_perbaikan_id' => $row->id,
                'asset_id' => $row->asset_id,
                'deskripsi_kerusakan' => $row->deskripsi_kerusakan,
                'created_at' => $row->created_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
        }
    }

    /** @param array<int, string> $columns */
    private function dropMovedColumns(string $tableName, array $columns): void
    {
        $existingColumns = array_values(array_filter($columns, static fn (string $column): bool => Schema::hasColumn($tableName, $column)));
        if ($existingColumns !== []) {
            Schema::table($tableName, static function (Blueprint $table) use ($existingColumns): void {
                $table->dropColumn($existingColumns);
            });
        }
    }

    private function archiveLegacyHistoryTables(): void
    {
        foreach ([
            'histori_letak_barang' => 'asset_mutasi_lama',
            'histori_perbaikan_barang' => 'asset_perbaikan_histori_lama',
        ] as $oldTable => $archiveTable) {
            if (Schema::hasTable($oldTable) && !Schema::hasTable($archiveTable)) {
                Schema::rename($oldTable, $archiveTable);
            }
        }
    }

    private function addCoreForeignKeys(): void
    {
        Schema::table('barang_kategori_detail', function (Blueprint $table): void {
            $table->foreign('barang_kategori_id', 'fk_bkd_kategori')->references('id')->on('barang_kategori')->restrictOnDelete();
        });
        Schema::table('barang', function (Blueprint $table): void {
            $table->foreign('barang_kategori_id', 'fk_barang_kategori')->references('id')->on('barang_kategori')->restrictOnDelete();
            $table->foreign('barang_kategori_detail_id', 'fk_barang_kategori_detail')->references('id')->on('barang_kategori_detail')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->integer('ruangan_id')->nullable()->change();
            $table->foreign('pegawai_id', 'fk_users_pegawai')->references('id')->on('pegawai')->nullOnDelete();
            $table->foreign('ruangan_id', 'fk_users_ruangan')->references('id')->on('ruangan')->nullOnDelete();
            $table->foreign('unit_id', 'fk_users_unit')->references('id')->on('units')->nullOnDelete();
        });
        Schema::table('reports', function (Blueprint $table): void {
            $table->integer('ruangan_id')->nullable()->change();
            $table->foreign('user_id', 'fk_reports_user')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('ruangan_id', 'fk_reports_room')->references('id')->on('ruangan')->nullOnDelete();
            $table->foreign('barang_id', 'fk_reports_barang')->references('id')->on('barang')->nullOnDelete();
            $table->foreign('unit_tujuan_id', 'fk_reports_unit')->references('id')->on('units')->nullOnDelete();
            $table->foreign('penindak_id', 'fk_reports_handler')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('report_actions', function (Blueprint $table): void {
            $table->foreign('report_id', 'fk_report_actions_report')->references('id')->on('reports')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_report_actions_user')->references('id')->on('users')->restrictOnDelete();
        });
        Schema::table('report_status_histories', function (Blueprint $table): void {
            $table->foreign('report_id', 'fk_report_status_report')->references('id')->on('reports')->cascadeOnDelete();
            $table->foreign('changed_by_id', 'fk_report_status_user')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('report_type_unit_routes', function (Blueprint $table): void {
            $table->foreign('unit_id', 'fk_report_type_unit')->references('id')->on('units')->restrictOnDelete();
        });
        Schema::table('ruangan_unit_routes', function (Blueprint $table): void {
            $table->foreign('ruangan_id', 'fk_room_route_room')->references('id')->on('ruangan')->cascadeOnDelete();
            $table->foreign('unit_id', 'fk_room_route_unit')->references('id')->on('units')->restrictOnDelete();
        });
    }

    private function dropCoreForeignKeys(): void
    {
        foreach ([
            'barang_kategori_detail' => ['fk_bkd_kategori'],
            'barang' => ['fk_barang_kategori', 'fk_barang_kategori_detail'],
            'users' => ['fk_users_pegawai', 'fk_users_ruangan', 'fk_users_unit'],
            'reports' => ['fk_reports_user', 'fk_reports_room', 'fk_reports_barang', 'fk_reports_unit', 'fk_reports_handler'],
            'report_actions' => ['fk_report_actions_report', 'fk_report_actions_user'],
            'report_status_histories' => ['fk_report_status_report', 'fk_report_status_user'],
            'report_type_unit_routes' => ['fk_report_type_unit'],
            'ruangan_unit_routes' => ['fk_room_route_room', 'fk_room_route_unit'],
        ] as $table => $constraints) {
            if (Schema::hasTable($table)) {
                Schema::table($table, static function (Blueprint $blueprint) use ($constraints): void {
                    foreach ($constraints as $constraint) {
                        $blueprint->dropForeign($constraint);
                    }
                });
            }
        }
    }

    private function restoreAssetTables(): void
    {
        if (Schema::hasTable('asset_detail') && Schema::hasTable('asset')) {
            Schema::table('asset', function (Blueprint $table): void {
                $table->string('merek', 100)->nullable();
                $table->string('model', 100)->nullable();
                $table->string('nomor_seri', 150)->nullable();
                $table->date('tanggal_perolehan')->nullable();
                $table->decimal('harga_perolehan', 15, 2)->nullable();
                $table->string('sumber_dana', 150)->nullable();
                $table->text('catatan')->nullable();
            });
            foreach (DB::table('asset_detail')->get() as $detail) {
                DB::table('asset')->where('id', $detail->asset_id)->update(collect(self::ASSET_DETAIL_FIELDS)->mapWithKeys(fn (string $field): array => [$field => $detail->{$field}])->all());
            }
        }

        foreach (['asset_perbaikan_riwayat', 'asset_perbaikan_detail', 'asset_perbaikan', 'asset_order_perbaikan_detail', 'asset_pemusnahan_riwayat', 'asset_pemusnahan_detail', 'asset_mutasi_riwayat', 'asset_mutasi_detail'] as $table) {
            Schema::dropIfExists($table);
        }
        if (Schema::hasTable('asset_detail')) {
            Schema::drop('asset_detail');
        }

        foreach ([
            'asset_mutasi' => 'mutasi_assets',
            'asset_pemusnahan' => 'pemusnahan_assets',
            'asset_order_perbaikan' => 'order_perbaikan',
            'asset_order_perbaikan_riwayat' => 'maintenance_order_histories',
            'asset_perbaikan_lama' => 'perbaikan_assets',
        ] as $current => $old) {
            if (Schema::hasTable($current)) {
                Schema::rename($current, $old);
            }
        }
        if (Schema::hasTable('maintenance_order_histories') && Schema::hasColumn('maintenance_order_histories', 'asset_order_perbaikan_id')) {
            Schema::table('maintenance_order_histories', function (Blueprint $table): void {
                $table->renameColumn('asset_order_perbaikan_id', 'order_perbaikan_id');
            });
        }
        if (Schema::hasTable('asset')) {
            Schema::rename('asset', 'assets');
        }
        if (Schema::hasTable('arsip_barang_asset_lama')) {
            Schema::rename('arsip_barang_asset_lama', 'legacy_barang_asset_data');
        }
    }

    private function restoreCategoryTables(): void
    {
        if (Schema::hasColumn('barang_kategori_detail', 'barang_kategori_id')) {
            Schema::table('barang_kategori_detail', function (Blueprint $table): void {
                $table->renameColumn('barang_kategori_id', 'kategori_id');
            });
        }
        if (Schema::hasColumn('barang', 'barang_kategori_id')) {
            Schema::table('barang', function (Blueprint $table): void {
                $table->renameColumn('barang_kategori_id', 'kategori_id');
            });
        }
        if (Schema::hasColumn('barang', 'barang_kategori_detail_id')) {
            Schema::table('barang', function (Blueprint $table): void {
                $table->renameColumn('barang_kategori_detail_id', 'subkategori_id');
            });
        }
        if (Schema::hasTable('barang_kategori_detail')) {
            Schema::rename('barang_kategori_detail', 'subkategori_barang');
        }
        if (Schema::hasTable('barang_kategori')) {
            Schema::rename('barang_kategori', 'kategori_barang');
        }
    }

    private function restorePermissionTables(): void
    {
        if (Schema::hasTable('user_menu_permissions')) {
            Schema::table('user_menu_permissions', function (Blueprint $table): void {
                $table->dropForeign('fk_user_menu_permissions_menu_permission');
                $table->dropPrimary('pk_user_menu_permissions');
            });
            Schema::rename('user_menu_permissions', 'user_permissions');
            Schema::table('user_permissions', function (Blueprint $table): void {
                $table->dropColumn('menu_id');
                $table->primary(['user_id', 'permission_id']);
            });
        }
        Schema::dropIfExists('menu_permissions');
        Schema::dropIfExists('menus');
        if (Schema::hasTable('arsip_peran_pengguna')) {
            Schema::rename('arsip_peran_pengguna', 'legacy_user_roles');
        }
    }

    private function restoreLegacyHistoryTables(): void
    {
        if (Schema::hasTable('asset_mutasi_lama')) {
            Schema::rename('asset_mutasi_lama', 'histori_letak_barang');
        }
        if (Schema::hasTable('asset_perbaikan_histori_lama')) {
            Schema::rename('asset_perbaikan_histori_lama', 'histori_perbaikan_barang');
        }
    }
};
