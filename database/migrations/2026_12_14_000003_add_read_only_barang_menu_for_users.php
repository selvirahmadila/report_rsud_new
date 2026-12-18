<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSION_KEY = 'master.barang.lihat';

    public function up(): void
    {
        $now = now();
        DB::table('permissions')->insertOrIgnore([
            'permission_key' => self::PERMISSION_KEY,
            'group_name' => 'Master',
            'label' => 'Daftar Barang',
            'description' => 'Lihat dan pilih barang untuk order perbaikan.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('menus')->insertOrIgnore([
            'menu_key' => self::PERMISSION_KEY,
            'group_name' => 'Master',
            'label' => 'Daftar Barang',
            'description' => 'Lihat dan pilih barang untuk order perbaikan.',
            'route_name' => 'user.inventory.index',
            'sort_order' => ((int) DB::table('menus')->max('sort_order')) + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $menuId = DB::table('menus')->where('menu_key', self::PERMISSION_KEY)->value('id');
        $permissionId = DB::table('permissions')->where('permission_key', self::PERMISSION_KEY)->value('id');
        DB::table('menu_permissions')->insertOrIgnore([
            'menu_id' => $menuId,
            'permission_id' => $permissionId,
        ]);

        $grants = DB::table('users')->pluck('id')->map(static fn (int $userId): array => [
            'user_id' => $userId,
            'menu_id' => $menuId,
            'permission_id' => $permissionId,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if ($grants !== []) {
            DB::table('user_menu_permissions')->insertOrIgnore($grants);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('menus')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('permission_key', self::PERMISSION_KEY)->value('id');
        $menuId = DB::table('menus')->where('menu_key', self::PERMISSION_KEY)->value('id');

        if ($permissionId !== null && Schema::hasTable('user_menu_permissions')) {
            DB::table('user_menu_permissions')->where('permission_id', $permissionId)->delete();
        }
        if ($menuId !== null && Schema::hasTable('menu_permissions')) {
            DB::table('menu_permissions')->where('menu_id', $menuId)->delete();
        }

        DB::table('permissions')->where('permission_key', self::PERMISSION_KEY)->delete();
        DB::table('menus')->where('menu_key', self::PERMISSION_KEY)->delete();
    }
};
