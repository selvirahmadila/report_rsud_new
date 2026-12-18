<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MaintenanceOrderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('name');
            $table->string('password');
            $table->string('role', 30);
            $table->integer('pegawai_id')->nullable();
            $table->boolean('is_super_user')->default(false);
            $table->boolean('is_active')->default(true);
        });
        Schema::create('permissions', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('permission_key')->unique();
        });
        Schema::create('user_menu_permissions', function (Blueprint $table): void {
            $table->integer('user_id');
            $table->unsignedInteger('permission_id');
            $table->unsignedInteger('menu_id');
        });
        Schema::create('barang_kategori', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nama_kategori');
        });
        Schema::create('barang_kategori_detail', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('barang_kategori_id');
            $table->string('nama_subkategori');
        });
        Schema::create('barang', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nama_barang');
            $table->unsignedInteger('barang_kategori_id')->nullable();
            $table->unsignedInteger('barang_kategori_detail_id')->nullable();
        });
        Schema::create('ruangan', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('nama_ruangan');
        });
        Schema::create('asset', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('kode_asset');
            $table->unsignedInteger('barang_id');
            $table->integer('ruangan_id')->nullable();
            $table->string('status');
            $table->string('kondisi');
        });
        Schema::create('barang_order_perbaikan', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('pelapor_id');
            $table->string('judul', 150)->nullable();
            $table->string('tujuan_pelaporan', 20)->nullable();
            $table->unsignedInteger('ditangani_oleh_id')->nullable();
            $table->string('status');
            $table->dateTime('tanggal_pengajuan');
            $table->dateTime('tanggal_selesai')->nullable();
            $table->timestamps();
        });
        Schema::create('barang_order_perbaikan_detail', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('barang_order_perbaikan_id');
            $table->unsignedInteger('asset_id')->nullable();
            $table->unsignedInteger('barang_id')->nullable();
            $table->text('deskripsi_kerusakan');
            $table->timestamps();
        });
        Schema::create('barang_order_perbaikan_foto', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('barang_order_perbaikan_id');
            $table->integer('uploaded_by_id')->nullable();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });
        Schema::create('barang_order_perbaikan_riwayat', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('barang_order_perbaikan_id');
            $table->integer('changed_by_id')->nullable();
            $table->string('status');
            $table->text('keterangan')->nullable();
            $table->dateTime('created_at');
        });
    }

    public function test_user_can_submit_order_to_ipsrs_or_it_and_see_the_destination_in_history(): void
    {
        DB::table('users')->insert([
            'id' => 1,
            'username' => 'user-test',
            'name' => 'User Test',
            'password' => 'irrelevant',
            'role' => 'user',
            'is_super_user' => false,
            'is_active' => true,
        ]);
        DB::table('permissions')->insert([
            ['id' => 1, 'permission_key' => 'maintenance.order'],
            ['id' => 2, 'permission_key' => 'maintenance.perbaikan'],
            ['id' => 3, 'permission_key' => 'master.barang.lihat'],
            ['id' => 4, 'permission_key' => 'assets.daftar'],
        ]);
        DB::table('user_menu_permissions')->insert([
            ['user_id' => 1, 'permission_id' => 1, 'menu_id' => 1],
            ['user_id' => 1, 'permission_id' => 2, 'menu_id' => 2],
            ['user_id' => 1, 'permission_id' => 3, 'menu_id' => 3],
            ['user_id' => 1, 'permission_id' => 4, 'menu_id' => 4],
        ]);
        DB::table('barang')->insert(['id' => 1, 'nama_barang' => 'Komputer']);
        DB::table('ruangan')->insert(['id' => 1, 'nama_ruangan' => 'Pendaftaran']);
        Storage::fake('public');

        $user = User::findOrFail(1);
        $this->actingAs($user)
            ->get(route('user.inventory.index'))
            ->assertOk()
            ->assertSee('Daftar Barang')
            ->assertSee('Komputer')
            ->assertSee('Order Perbaikan')
            ->assertDontSee('Edit')
            ->assertDontSee('Hapus');

        $this->actingAs($user)->get(route('master.barang.edit', 1))->assertForbidden();
        $this->actingAs($user)->delete(route('master.barang.destroy', 1))->assertForbidden();
        $this->actingAs($user)->get(route('admin.inventory.create'))->assertForbidden();
        $this->actingAs($user)->get(route('assets.create'))->assertForbidden();

        $this->actingAs($user)
            ->get(route('maintenance.orders.create'))
            ->assertOk()
            ->assertSee('Judul laporan')
            ->assertSee('Barang yang dilaporkan')
            ->assertSee('Tujuan pelaporan')
            ->assertSee('IPSRS')
            ->assertSee('IT')
            ->assertSee('Foto bukti')
            ->assertSee('Komputer');

        $payload = [
            'judul' => 'Komputer ruang pendaftaran bermasalah',
            'barang_id' => 1,
            'tujuan_pelaporan' => 'IT',
            'deskripsi_kerusakan' => 'Komputer tidak dapat dinyalakan.',
            'tanggal_pengajuan' => now()->format('Y-m-d\\TH:i'),
            'foto' => UploadedFile::fake()->createWithContent(
                'komputer-rusak.png',
                (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/Zy8AAAAASUVORK5CYII='),
            ),
        ];

        $this->actingAs($user)
            ->post(route('maintenance.orders.store'), $payload)
            ->assertRedirect(route('maintenance.orders.index'));

        $this->assertDatabaseHas('barang_order_perbaikan', [
            'pelapor_id' => 1,
            'judul' => 'Komputer ruang pendaftaran bermasalah',
            'tujuan_pelaporan' => 'IT',
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('barang_order_perbaikan_riwayat', [
            'changed_by_id' => 1,
            'status' => 'menunggu',
            'keterangan' => 'Order "Komputer ruang pendaftaran bermasalah" diajukan ke IT.',
        ]);
        $photo = DB::table('barang_order_perbaikan_foto')->first();
        $this->assertNotNull($photo);
        $this->assertStringStartsWith('order-perbaikan/' . now()->format('Y') . '/', $photo->path);
        Storage::disk('public')->assertExists($photo->path);
        $this->actingAs($user)
            ->get(route('maintenance.orders.photos.show', ['orderId' => 1, 'photoId' => $photo->id]))
            ->assertOk();

        DB::table('users')->insert([
            'id' => 2,
            'username' => 'other-user',
            'name' => 'Other User',
            'password' => 'irrelevant',
            'role' => 'user',
            'is_super_user' => false,
            'is_active' => true,
        ]);
        $this->actingAs(User::findOrFail(2))
            ->get(route('maintenance.orders.photos.show', ['orderId' => 1, 'photoId' => $photo->id]))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('maintenance.orders.index'))
            ->assertOk()
            ->assertViewHas('canHandle', false)
            ->assertSee('Buat Order Perbaikan')
            ->assertSee('Riwayat Order Perbaikan')
            ->assertSee('IT');

        $this->actingAs($user)
            ->get(route('maintenance.repairs.index'))
            ->assertOk()
            ->assertViewHas('canHandle', true)
            ->assertSee('Daftar Order Masuk')
            ->assertDontSee('Buat Order Perbaikan');

        $this->actingAs($user)
            ->post(route('maintenance.orders.store'), [...$payload, 'foto' => null, 'tujuan_pelaporan' => 'IPSRS'])
            ->assertRedirect(route('maintenance.orders.index'));
        $this->assertDatabaseHas('barang_order_perbaikan', ['tujuan_pelaporan' => 'IPSRS']);
        $this->assertDatabaseHas('barang_order_perbaikan_riwayat', [
            'keterangan' => 'Order "Komputer ruang pendaftaran bermasalah" diajukan ke IPSRS.',
        ]);

        $this->from(route('maintenance.orders.create'))
            ->actingAs($user)
            ->post(route('maintenance.orders.store'), [...$payload, 'foto' => null, 'tujuan_pelaporan' => 'Unit lain'])
            ->assertSessionHasErrors('tujuan_pelaporan');

        $this->assertSame(2, DB::table('barang_order_perbaikan')->count());
    }
}
