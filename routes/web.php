<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AdminAccountManagementController;
use App\Http\Controllers\AdminPegawaiController;
use App\Http\Controllers\HandlerReportController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminInventoryController;
use App\Http\Controllers\UserBarangController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MasterBarangController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetOperationController;
use App\Http\Controllers\MaintenanceOrderController;
use App\Http\Controllers\MasterRuanganController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| PUBLIC
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});


/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login.process');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware(['auth', 'account.active'])
    ->name('logout');

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
        ->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'show'])
        ->name('profile');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.update');
});

Route::middleware(['auth', 'account.active', 'permission:maintenance.order'])->prefix('maintenance/orders')->name('maintenance.orders.')->group(function (): void {
    Route::get('/', [MaintenanceOrderController::class, 'index'])->name('index');
    Route::get('/create', [MaintenanceOrderController::class, 'create'])->name('create');
    Route::post('/', [MaintenanceOrderController::class, 'store'])->name('store');
    Route::get('/{id}', [MaintenanceOrderController::class, 'show'])->name('show');
});

Route::middleware(['auth', 'account.active', 'permission:maintenance.perbaikan'])->prefix('maintenance/repairs')->name('maintenance.repairs.')->group(function (): void {
    Route::get('/', [MaintenanceOrderController::class, 'index'])->name('index');
    Route::get('/{id}', [MaintenanceOrderController::class, 'show'])->name('show');
    Route::put('/{id}', [MaintenanceOrderController::class, 'update'])->name('update');
});

Route::get('/maintenance/orders/{orderId}/photos/{photoId}', [MaintenanceOrderController::class, 'photo'])
    ->middleware(['auth', 'account.active'])
    ->name('maintenance.orders.photos.show');

Route::middleware(['auth', 'account.active', 'permission:master.barang'])->prefix('master/barang')->name('master.barang.')->group(function (): void {
    Route::get('/', [MasterBarangController::class, 'index'])->name('index');
    Route::get('/create', [MasterBarangController::class, 'create'])->name('create');
    Route::post('/', [MasterBarangController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [MasterBarangController::class, 'edit'])->name('edit');
    Route::put('/{id}', [MasterBarangController::class, 'update'])->name('update');
    Route::delete('/{id}', [MasterBarangController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'account.active', 'permission:master.ruangan'])->prefix('master/ruangan')->name('master.ruangan.')->group(function (): void {
    Route::get('/', [MasterRuanganController::class, 'index'])->name('index');
    Route::post('/', [MasterRuanganController::class, 'store'])->name('store');
    Route::put('/{id}', [MasterRuanganController::class, 'update'])->name('update');
    Route::delete('/{id}', [MasterRuanganController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'account.active', 'permission:assets.daftar'])->prefix('assets')->name('assets.')->group(function (): void {
    Route::get('/', [AssetController::class, 'index'])->name('index');
    Route::get('/create', [AssetController::class, 'create'])->middleware('permission:master.barang')->name('create');
    Route::post('/', [AssetController::class, 'store'])->middleware('permission:master.barang')->name('store');
    Route::get('/{id}/edit', [AssetController::class, 'edit'])->middleware('permission:master.barang')->name('edit');
    Route::put('/{id}', [AssetController::class, 'update'])->middleware('permission:master.barang')->name('update');
    Route::get('/{id}', [AssetController::class, 'show'])->name('show');
});

Route::middleware(['auth', 'account.active', 'permission:assets.mutasi'])->prefix('asset-mutations')->name('assets.mutations.')->group(function (): void {
    Route::get('/', [AssetOperationController::class, 'mutations'])->name('index');
    Route::get('/create', [AssetOperationController::class, 'createMutation'])->name('create');
    Route::post('/', [AssetOperationController::class, 'storeMutation'])->name('store');
});

Route::middleware(['auth', 'account.active', 'permission:assets.pemusnahan'])->prefix('asset-disposals')->name('assets.disposals.')->group(function (): void {
    Route::get('/', [AssetOperationController::class, 'disposals'])->name('index');
    Route::get('/create', [AssetOperationController::class, 'createDisposal'])->name('create');
    Route::post('/', [AssetOperationController::class, 'storeDisposal'])->name('store');
});


/*
|--------------------------------------------------------------------------
| USER
|--------------------------------------------------------------------------
|
| Port aplikasi bersama:
| http://127.0.0.1:8000
|
*/

Route::middleware([
    'auth',
    'account.active',
])
    ->prefix('user')
    ->name('user.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', fn () => redirect()->route('dashboard'))
            ->name('dashboard');

        Route::get('/barang', [UserBarangController::class, 'index'])
            ->middleware('permission:master.barang.lihat')
            ->name('inventory.index');


        /*
        |--------------------------------------------------------------------------
        | LAPORAN
        |--------------------------------------------------------------------------
        */

        // Daftar laporan
        Route::get('/reports', [ReportController::class, 'index'])
            ->middleware('permission:maintenance.order')
            ->name('reports.index');

        // Form buat laporan
        Route::get('/reports/create', [ReportController::class, 'create'])
            ->middleware('permission:maintenance.order')
            ->name('reports.create');

        // Simpan laporan baru
        Route::post('/reports', [ReportController::class, 'store'])
            ->middleware('permission:maintenance.order')
            ->name('reports.store');

        // Form edit laporan
        Route::get('/reports/{id}/edit', [ReportController::class, 'edit'])
            ->middleware('permission:maintenance.order')
            ->name('reports.edit');

        // Update laporan
        Route::put('/reports/{id}', [ReportController::class, 'update'])
            ->middleware('permission:maintenance.order')
            ->name('reports.update');

        Route::patch('/reports/{id}/cancel', [ReportController::class, 'cancel'])
            ->middleware('permission:maintenance.order')
            ->name('reports.cancel');

        // Detail laporan
        Route::get('/reports/{id}', [ReportController::class, 'show'])
            ->middleware('permission:maintenance.order')
            ->name('reports.show');

        Route::get('/penanganan', [HandlerReportController::class, 'index'])->middleware('permission:maintenance.perbaikan')->name('handling.index');
        Route::get('/riwayat-penanganan', [HandlerReportController::class, 'history'])->middleware('permission:maintenance.perbaikan')->name('handling.history');
        Route::get('/penanganan/{id}', [HandlerReportController::class, 'show'])->middleware('permission:maintenance.perbaikan')->name('handling.show');
        Route::post('/penanganan/{id}/claim', [HandlerReportController::class, 'claim'])->middleware('permission:maintenance.perbaikan')->name('handling.claim');
        Route::put('/penanganan/{id}', [HandlerReportController::class, 'update'])->middleware('permission:maintenance.perbaikan')->name('handling.update');


        /*
        |--------------------------------------------------------------------------
        | PROFIL
        |--------------------------------------------------------------------------
        */

        Route::get('/profile', [ProfileController::class, 'show'])
            ->name('profile');

        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
            ->name('profile.update');

    });


/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
|
| Port aplikasi bersama:
| http://127.0.0.1:8000
|
*/

Route::middleware([
    'auth',
    'account.active',
])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', fn () => redirect()->route('dashboard'))
            ->name('dashboard');


        /*
        |--------------------------------------------------------------------------
        | LAPORAN
        |--------------------------------------------------------------------------
        */

        // Daftar laporan
        Route::get('/reports', [AdminReportController::class, 'index'])
            ->middleware('permission:maintenance.perbaikan')
            ->name('reports.index');

        // Detail laporan
        Route::get('/reports/{id}', [AdminReportController::class, 'show'])
            ->middleware('permission:maintenance.perbaikan')
            ->name('reports.show');

        Route::get('/inventory/maintenance', [AdminInventoryController::class, 'maintenanceIndex'])
            ->middleware('permission:maintenance.perbaikan')
            ->name('inventory.maintenance');
        Route::get('/inventory/categories', [AdminInventoryController::class, 'categories'])
            ->middleware('permission:master.kategori')
            ->name('inventory.categories');
        Route::post('/inventory/categories', [AdminInventoryController::class, 'storeCategory'])
            ->middleware('permission:master.kategori')
            ->name('inventory.categories.store');
        Route::put('/inventory/categories/{id}', [AdminInventoryController::class, 'updateCategory'])
            ->middleware('permission:master.kategori')
            ->name('inventory.categories.update');
        Route::delete('/inventory/categories/{id}', [AdminInventoryController::class, 'deleteCategory'])
            ->middleware('permission:master.kategori')
            ->name('inventory.categories.delete');
        Route::post('/inventory/subcategories', [AdminInventoryController::class, 'storeSubcategory'])
            ->middleware('permission:master.kategori')
            ->name('inventory.subcategories.store');
        Route::put('/inventory/subcategories/{id}', [AdminInventoryController::class, 'updateSubcategory'])
            ->middleware('permission:master.kategori')
            ->name('inventory.subcategories.update');
        Route::delete('/inventory/subcategories/{id}', [AdminInventoryController::class, 'deleteSubcategory'])
            ->middleware('permission:master.kategori')
            ->name('inventory.subcategories.delete');
        Route::get('/inventory', [AdminInventoryController::class, 'index'])
            ->middleware('permission:master.barang')
            ->name('inventory.index');
        Route::get('/inventory/create', [AdminInventoryController::class, 'create'])
            ->middleware('permission:master.barang')
            ->name('inventory.create');
        Route::post('/inventory', [AdminInventoryController::class, 'store'])
            ->middleware('permission:master.barang')
            ->name('inventory.store');
        Route::get('/inventory/{id}/edit', [AdminInventoryController::class, 'edit'])
            ->middleware('permission:master.barang')
            ->name('inventory.edit');
        Route::put('/inventory/{id}', [AdminInventoryController::class, 'update'])
            ->middleware('permission:master.barang')
            ->name('inventory.update');
        Route::get('/inventory/{id}', [AdminInventoryController::class, 'show'])
            ->middleware('permission:master.barang')
            ->name('inventory.show');


        /*
        |--------------------------------------------------------------------------
        | PENGGUNA
        |--------------------------------------------------------------------------
        */

        Route::get('/users', [AdminAccountManagementController::class, 'kelola'])
            ->middleware('permission:master.akun')
            ->name('users.index');
        Route::get('/users/create', [AdminAccountController::class, 'create'])
            ->middleware('permission:master.akun')
            ->name('users.create');
        Route::post('/users', [AdminAccountController::class, 'store'])
            ->middleware('permission:master.akun')
            ->name('users.store');
        Route::get('/users/{id}/edit', [AdminAccountController::class, 'edit'])
            ->middleware('permission:master.akun')
            ->name('users.edit');
        Route::put('/users/{id}', [AdminAccountController::class, 'update'])
            ->middleware('permission:master.akun')
            ->name('users.update');
        Route::get('/users/{id}/password', [AdminAccountController::class, 'resetPasswordForm'])
            ->middleware('permission:master.akun')
            ->name('users.password.edit');
        Route::put('/users/{id}/password', [AdminAccountController::class, 'resetPassword'])
            ->middleware('permission:master.akun')
            ->name('users.password.update');
        Route::get('/pegawai', [AdminPegawaiController::class, 'index'])
            ->middleware('permission:master.pegawai')
            ->name('pegawai.index');


        /*
        |--------------------------------------------------------------------------
        | STATISTIK
        |--------------------------------------------------------------------------
        */

        Route::get('/statistics', function () {
            return 'Statistik';
        })->middleware('permission:master.akun')->name('statistics');


        /*
        |--------------------------------------------------------------------------
        | PROFIL
        |--------------------------------------------------------------------------
        */

        Route::get('/profile', [ProfileController::class, 'show'])
            ->name('profile');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
            ->name('profile.update');

    });


