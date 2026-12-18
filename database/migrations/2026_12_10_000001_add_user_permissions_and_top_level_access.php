<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = [
        ['permission_key' => 'master.barang', 'group_name' => 'Master', 'label' => 'Barang', 'description' => 'Kelola master jenis barang.'],
        ['permission_key' => 'master.kategori', 'group_name' => 'Master', 'label' => 'Kategori', 'description' => 'Kelola kategori barang.'],
        ['permission_key' => 'master.ruangan', 'group_name' => 'Master', 'label' => 'Ruangan', 'description' => 'Kelola ruangan dan unit kerja.'],
        ['permission_key' => 'master.pegawai', 'group_name' => 'Master', 'label' => 'Pegawai', 'description' => 'Kelola data pegawai.'],
        ['permission_key' => 'master.akun', 'group_name' => 'Master', 'label' => 'Akun', 'description' => 'Kelola akun dan hak akses.'],
        ['permission_key' => 'assets.daftar', 'group_name' => 'Asset', 'label' => 'Daftar Asset', 'description' => 'Lihat dan kelola unit asset.'],
        ['permission_key' => 'assets.mutasi', 'group_name' => 'Asset', 'label' => 'Mutasi Barang', 'description' => 'Pindahkan asset antar-ruangan.'],
        ['permission_key' => 'assets.pemusnahan', 'group_name' => 'Asset', 'label' => 'Pemusnahan Asset', 'description' => 'Catat asset yang dikeluarkan dari inventaris aktif.'],
        ['permission_key' => 'maintenance.order', 'group_name' => 'Maintenance', 'label' => 'Order Perbaikan Alat', 'description' => 'Ajukan dan pantau order perbaikan asset.'],
        ['permission_key' => 'maintenance.perbaikan', 'group_name' => 'Maintenance', 'label' => 'Perbaikan Alat', 'description' => 'Tindak lanjuti order dan catat hasil perbaikan.'],
    ];

    public function up(): void
    {
        $topLevelUserIds = array_values(array_unique(array_filter(array_map('intval', (array) config('app.initial_super_user_ids', [])))));
        $existingTopLevelUserIds = DB::table('users')->whereIn('id', $topLevelUserIds)->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        if ($topLevelUserIds === [] || count($existingTopLevelUserIds) !== count($topLevelUserIds)) {
            throw new \RuntimeException('Pastikan INITIAL_SUPER_USER_IDS berisi ID akun yang semuanya tersedia di tabel users.');
        }

        $oldRoles = DB::table('users')->select(['id', 'role'])->get();
        if (Schema::hasTable('legacy_user_roles')) {
            $storedRoles = DB::table('legacy_user_roles')->get()->keyBy('user_id');
            $oldRoles = $oldRoles->map(static function (object $user) use ($storedRoles): object {
                if ($storedRoles->has($user->id)) {
                    $user->role = $storedRoles->get($user->id)->role;
                }

                return $user;
            });
        }

        $missingUserColumns = array_values(array_filter(
            ['is_super_user', 'is_active'],
            static fn (string $column): bool => !Schema::hasColumn('users', $column),
        ));
        if ($missingUserColumns !== []) {
            Schema::table('users', function (Blueprint $table) use ($missingUserColumns): void {
                if (in_array('is_super_user', $missingUserColumns, true)) {
                    $table->boolean('is_super_user')->default(false);
                }
                if (in_array('is_active', $missingUserColumns, true)) {
                    $table->boolean('is_active')->default(true);
                }
            });
        }

        if (!Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('permission_key', 100)->unique();
                $table->string('group_name', 50);
                $table->string('label', 100);
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('user_permissions')) {
            Schema::create('user_permissions', function (Blueprint $table): void {
                $table->integer('user_id');
                $table->unsignedInteger('permission_id');
                $table->timestamps();
                $table->primary(['user_id', 'permission_id']);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('legacy_user_roles')) {
            Schema::create('legacy_user_roles', function (Blueprint $table): void {
                $table->integer('user_id')->primary();
                $table->string('role', 30);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        $now = now();
        DB::table('permissions')->insertOrIgnore(array_map(
            static fn (array $permission): array => [...$permission, 'created_at' => $now, 'updated_at' => $now],
            self::PERMISSIONS,
        ));

        foreach ($oldRoles as $oldRole) {
            DB::table('legacy_user_roles')->insertOrIgnore([
                'user_id' => $oldRole->id,
                'role' => $oldRole->role,
            ]);
        }

        DB::table('users')->whereNotIn('id', $topLevelUserIds)->update(['is_super_user' => false]);
        DB::table('users')->update(['role' => 'user']);
        DB::table('users')->whereIn('id', $topLevelUserIds)->update(['is_super_user' => true, 'is_active' => true]);

        $permissionIds = DB::table('permissions')->pluck('id', 'permission_key');
        $allPermissionKeys = array_column(self::PERMISSIONS, 'permission_key');
        $userRows = DB::table('users')->select(['id', 'ruangan_id'])->get();
        $grants = [];

        foreach ($userRows as $user) {
            $oldRole = $oldRoles->firstWhere('id', $user->id)?->role;
            $permissionKeys = $oldRole === 'admin'
                ? $allPermissionKeys
                : ['assets.daftar', 'maintenance.order'];

            if ($oldRole !== 'admin' && $user->ruangan_id !== null) {
                $permissionKeys[] = 'maintenance.perbaikan';
            }

            if (in_array((int) $user->id, $topLevelUserIds, true)) {
                $permissionKeys = $allPermissionKeys;
            }

            foreach (array_unique($permissionKeys) as $permissionKey) {
                $grants[] = [
                    'user_id' => $user->id,
                    'permission_id' => $permissionIds[$permissionKey],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($grants !== []) {
            DB::table('user_permissions')->insertOrIgnore($grants);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('legacy_user_roles')) {
            DB::table('legacy_user_roles')->get()->each(static function (object $legacyRole): void {
                DB::table('users')->where('id', $legacyRole->user_id)->update(['role' => $legacyRole->role]);
            });
        }

        Schema::dropIfExists('legacy_user_roles');
        Schema::dropIfExists('user_permissions');
        Schema::dropIfExists('permissions');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['is_super_user', 'is_active']);
        });
    }
};
