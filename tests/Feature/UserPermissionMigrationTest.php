<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserPermissionMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
    }

    public function test_legacy_roles_are_converted_and_permissions_are_preserved(): void
    {
        Schema::dropIfExists('legacy_user_roles');
        Schema::dropIfExists('user_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('role', 30);
            $table->unsignedInteger('ruangan_id')->nullable();
        });

        DB::table('users')->insert([
            ['id' => 68, 'username' => 'top-level', 'role' => 'user', 'ruangan_id' => null],
            ['id' => 70, 'username' => 'legacy-admin', 'role' => 'admin', 'ruangan_id' => null],
            ['id' => 71, 'username' => 'room-user', 'role' => 'user', 'ruangan_id' => 15],
        ]);

        Config::set('app.initial_super_user_ids', [68, 70]);
        $migration = require database_path('migrations/2026_12_10_000001_add_user_permissions_and_top_level_access.php');
        $migration->up();

        $this->assertDatabaseHas('users', ['id' => 68, 'role' => 'user', 'is_super_user' => true, 'is_active' => true]);
        $this->assertDatabaseHas('users', ['id' => 70, 'role' => 'user', 'is_super_user' => true, 'is_active' => true]);
        $this->assertSame(10, DB::table('permissions')->count());
        $this->assertTrue(User::findOrFail(68)->hasPermission('assets.pemusnahan'));
        $this->assertTrue(User::findOrFail(70)->hasPermission('assets.pemusnahan'));
        $this->assertTrue(User::findOrFail(70)->hasPermission('master.akun'));
        $this->assertTrue(User::findOrFail(71)->hasPermission('maintenance.perbaikan'));
        $this->assertFalse(User::findOrFail(71)->hasPermission('master.akun'));

        $migration->down();

        $this->assertDatabaseHas('users', ['id' => 70, 'role' => 'admin']);
        $this->assertDatabaseMissing('users', ['id' => 68, 'is_super_user' => true]);
    }
}
