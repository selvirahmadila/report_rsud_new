<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\AssetDisposalDetail;
use App\Models\AssetDisposalHistory;
use App\Models\AssetMutation;
use App\Models\AssetMutationDetail;
use App\Models\AssetMutationHistory;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssetOperationController extends Controller
{
    public function mutations(): View
    {
        $rows = AssetMutation::with([
            'details.asset.barang', 'details.dariRuangan', 'details.keRuangan', 'diajukanOleh', 'disetujuiOleh',
        ])->latest('tanggal_pengajuan')->paginate(25);

        return view('admin.assets.mutations', ['rows' => $rows]);
    }

    public function createMutation(): View
    {
        return view('admin.assets.mutation-form', [
            'assets' => Asset::with(['detail', 'barang', 'ruangan'])->where('status', 'aktif')->orderBy('id')->get(),
            'rooms' => Ruangan::options(),
        ]);
    }

    public function storeMutation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:asset,id'],
            'ke_ruangan_id' => ['required', 'exists:ruangan,id'],
            'tanggal_mutasi' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $asset = Asset::whereKey($data['asset_id'])->lockForUpdate()->firstOrFail();
            abort_if($asset->status !== 'aktif', 422, 'Asset tidak aktif tidak dapat diajukan untuk mutasi.');
            abort_if((int) $asset->ruangan_id === (int) $data['ke_ruangan_id'], 422, 'Ruangan tujuan sama dengan lokasi saat ini.');

            $mutation = AssetMutation::create([
                'status' => 'diajukan',
                'diajukan_oleh_id' => $request->user()->id,
                'tanggal_pengajuan' => $data['tanggal_mutasi'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);
            AssetMutationDetail::create([
                'asset_mutasi_id' => $mutation->id,
                'asset_id' => $asset->id,
                'dari_ruangan_id' => $asset->ruangan_id,
                'ke_ruangan_id' => $data['ke_ruangan_id'],
            ]);
            AssetMutationHistory::create([
                'asset_mutasi_id' => $mutation->id,
                'user_id' => $request->user()->id,
                'status' => 'diajukan',
                'catatan' => $data['keterangan'] ?? 'Pengajuan mutasi dibuat.',
                'created_at' => now(),
            ]);
        });

        return redirect()->route('assets.mutations.index')->with('success', 'Pengajuan mutasi berhasil dicatat.');
    }

    public function disposals(): View
    {
        $rows = AssetDisposal::with(['details.asset.barang', 'diajukanOleh', 'disetujuiOleh'])
            ->latest('tanggal_pengajuan')->paginate(25);

        return view('admin.assets.disposals', ['rows' => $rows]);
    }

    public function createDisposal(): View
    {
        return view('admin.assets.disposal-form', [
            'assets' => Asset::with('detail', 'barang')->where('status', 'aktif')->orderBy('id')->get(),
        ]);
    }

    public function storeDisposal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:asset,id'],
            'tanggal_pemusnahan' => ['required', 'date'],
            'alasan' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $asset = Asset::whereKey($data['asset_id'])->lockForUpdate()->firstOrFail();
            abort_if($asset->status !== 'aktif', 422, 'Asset sudah tidak aktif.');

            $disposal = AssetDisposal::create([
                'status' => 'diajukan',
                'diajukan_oleh_id' => $request->user()->id,
                'tanggal_pengajuan' => $data['tanggal_pemusnahan'],
                'alasan' => $data['alasan'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);
            AssetDisposalDetail::create(['asset_pemusnahan_id' => $disposal->id, 'asset_id' => $asset->id]);
            AssetDisposalHistory::create([
                'asset_pemusnahan_id' => $disposal->id,
                'user_id' => $request->user()->id,
                'status' => 'diajukan',
                'catatan' => $data['keterangan'] ?? $data['alasan'],
                'created_at' => now(),
            ]);
        });

        return redirect()->route('assets.disposals.index')->with('success', 'Pengajuan pemusnahan dicatat tanpa menghapus asset.');
    }
}
