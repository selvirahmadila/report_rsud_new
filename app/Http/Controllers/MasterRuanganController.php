<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MasterRuanganController extends Controller
{
    public function index(): View
    {
        $rooms = Ruangan::query()->withCount(['users', 'assets'])->orderBy('nama_ruangan')->paginate(25);
        return view('admin.master.ruangan.index', compact('rooms'));
    }
    public function store(Request $request): RedirectResponse
    {
        Ruangan::create($request->validate(['nama_ruangan' => ['required', 'string', 'max:150']]));
        return back()->with('success', 'Ruangan berhasil ditambahkan.');
    }
    public function update(Request $request, int $id): RedirectResponse
    {
        $room = Ruangan::findOrFail($id);
        $data = $request->validate(['nama_ruangan' => ['required', 'string', 'max:150']]);
        DB::transaction(function () use ($room, $data): void {
            $duplicateIds = Ruangan::where('nama_ruangan', $room->nama_ruangan)->pluck('id');
            Ruangan::whereIn('id', $duplicateIds)->update(['nama_ruangan' => $data['nama_ruangan']]);
        });
        return back()->with('success', 'Nama ruangan dan baris lama dengan nama sama diperbarui bersama.');
    }
    public function destroy(int $id): RedirectResponse
    {
        $room = Ruangan::findOrFail($id);
        $duplicateIds = Ruangan::where('nama_ruangan', $room->nama_ruangan)->pluck('id');
        $referenced = User::whereIn('ruangan_id', $duplicateIds)->exists() || Asset::whereIn('ruangan_id', $duplicateIds)->exists()
            || DB::table('asset_mutasi_detail')->whereIn('dari_ruangan_id', $duplicateIds)->orWhereIn('ke_ruangan_id', $duplicateIds)->exists()
            || DB::table('ruangan_unit_routes')->whereIn('ruangan_id', $duplicateIds)->exists()
            || DB::table('reports')->whereIn('ruangan_id', $duplicateIds)->exists();
        if ($referenced) return back()->with('error', 'Ruangan masih digunakan oleh akun, asset, mutasi, atau laporan.');
        Ruangan::whereKey($id)->delete();
        return back()->with('success', 'Ruangan berhasil dihapus.');
    }
}
