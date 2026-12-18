<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetDetail;
use App\Models\Barang;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,dimusnahkan'],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
        ]);

        $assets = Asset::with(['detail', 'barang.kategori', 'ruangan'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($assetQuery) use ($search): void {
                    $assetQuery->where('id', 'like', "%{$search}%")
                        ->orWhereHas('detail', fn ($detailQuery) => $detailQuery->where('nomor_seri', 'like', "%{$search}%"))
                        ->orWhereHas('barang', fn ($barangQuery) => $barangQuery->where('nama_barang', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['ruangan_id'] ?? null, fn ($query, int $roomId) => $query->where('ruangan_id', $roomId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.assets.index', ['assets' => $assets, 'rooms' => Ruangan::options(), 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.assets.create', ['barang' => Barang::orderBy('nama_barang')->get(), 'rooms' => Ruangan::options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barang_id' => ['required', 'integer', 'exists:barang,id'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:500'],
            'merek' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'nomor_seri' => ['nullable', 'string', 'max:150'],
            'tanggal_perolehan' => ['nullable', 'date'],
            'harga_perolehan' => ['nullable', 'numeric', 'min:0'],
            'sumber_dana' => ['nullable', 'string', 'max:150'],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'kondisi' => ['required', 'in:baik,rusak,perlu_perbaikan'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ]);

        $createdCount = DB::transaction(function () use ($data): int {
            Barang::findOrFail($data['barang_id']);
            for ($index = 0; $index < $data['jumlah']; $index++) {
                $asset = Asset::create([
                    'barang_id' => $data['barang_id'],
                    'ruangan_id' => $data['ruangan_id'] ?? null,
                    'kondisi' => $data['kondisi'],
                    'status' => 'aktif',
                ]);

                $serial = $data['nomor_seri'] ?? null;
                if ($serial !== null && $data['jumlah'] > 1) {
                    $serial .= '-' . ($index + 1);
                }

                AssetDetail::create([
                    'asset_id' => $asset->id,
                    'merek' => $data['merek'] ?? null,
                    'model' => $data['model'] ?? null,
                    'nomor_seri' => $serial,
                    'tanggal_perolehan' => $data['tanggal_perolehan'] ?? null,
                    'harga_perolehan' => $data['harga_perolehan'] ?? null,
                    'sumber_dana' => $data['sumber_dana'] ?? null,
                    'catatan' => $data['catatan'] ?? null,
                ]);
            }

            return (int) $data['jumlah'];
        });

        return redirect()->route('assets.index')->with('success', $createdCount . ' unit asset berhasil dibuat.');
    }

    public function show(int $id): View
    {
        $asset = Asset::with([
            'detail', 'barang.kategori', 'ruangan',
            'mutations.mutation.details.dariRuangan', 'mutations.mutation.details.keRuangan',
            'mutations.mutation.diajukanOleh', 'mutations.mutation.disetujuiOleh',
            'disposals.disposal.diajukanOleh', 'disposals.disposal.histories.user',
            'maintenanceOrders.order.pelapor', 'maintenanceOrders.order.repairs.details',
            'maintenanceOrders.order.repairs.teknisi', 'maintenanceOrders.order.histories.changedBy',
        ])->findOrFail($id);

        return view('admin.assets.show', ['asset' => $asset]);
    }

    public function edit(int $id): View
    {
        return view('admin.assets.edit', [
            'asset' => Asset::with('detail')->findOrFail($id),
            'barang' => Barang::orderBy('nama_barang')->get(),
            'rooms' => Ruangan::options(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $asset = Asset::with('detail')->findOrFail($id);
        abort_if($asset->legacy_barang_id !== null, 403, 'Data asset legacy perlu dipertahankan.');
        abort_if($asset->status !== 'aktif', 403, 'Asset yang sudah tidak aktif tidak dapat diedit.');

        $data = $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'merek' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'nomor_seri' => ['nullable', 'string', 'max:150'],
            'tanggal_perolehan' => ['nullable', 'date'],
            'harga_perolehan' => ['nullable', 'numeric', 'min:0'],
            'sumber_dana' => ['nullable', 'string', 'max:150'],
            'ruangan_id' => ['nullable', 'exists:ruangan,id'],
            'kondisi' => ['required', 'in:baik,rusak,perlu_perbaikan'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($asset, $data): void {
            $asset->update([
                'barang_id' => $data['barang_id'],
                'ruangan_id' => $data['ruangan_id'] ?? null,
                'kondisi' => $data['kondisi'],
            ]);
            AssetDetail::updateOrCreate(
                ['asset_id' => $asset->id],
                [
                    'merek' => $data['merek'] ?? null,
                    'model' => $data['model'] ?? null,
                    'nomor_seri' => $data['nomor_seri'] ?? null,
                    'tanggal_perolehan' => $data['tanggal_perolehan'] ?? null,
                    'harga_perolehan' => $data['harga_perolehan'] ?? null,
                    'sumber_dana' => $data['sumber_dana'] ?? null,
                    'catatan' => $data['catatan'] ?? null,
                ],
            );
        });

        return redirect()->route('assets.show', $asset->id)->with('success', 'Asset berhasil diperbarui.');
    }
}
