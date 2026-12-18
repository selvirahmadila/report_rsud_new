<?php

namespace App\Http\Controllers;

use App\Models\AssetRepair;
use App\Models\AssetRepairDetail;
use App\Models\AssetRepairHistory;
use App\Models\Barang;
use App\Models\Asset;
use App\Models\MaintenanceOrder;
use App\Models\MaintenanceOrderHistory;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class MaintenanceOrderController extends Controller
{
    private const TUJUAN_PELAPORAN = ['IPSRS', 'IT'];

    public function index(Request $request): View
    {
        $canHandle = $request->routeIs('maintenance.repairs.*');
        $query = MaintenanceOrder::with(['details.barang', 'details.asset.barang', 'details.asset.ruangan', 'pelapor.pegawai'])
            ->latest('tanggal_pengajuan');
        if (!$canHandle) {
            $query->where('pelapor_id', $request->user()->id);
        } else {
            $query->whereIn('tujuan_pelaporan', $this->destinationsFor($request->user()));
        }

        return view('maintenance.orders.index', [
            'orders' => $query->paginate(20)->withQueryString(),
            'canHandle' => $canHandle,
        ]);
    }

    public function create(Request $request): View
    {
        $selection = $request->validate([
            'barang_id' => ['nullable', 'integer', 'exists:barang,id'],
        ]);

        return view('maintenance.orders.create', [
            'barang' => Barang::orderBy('nama_barang')->get(),
            'selectedBarangId' => $selection['barang_id'] ?? null,
            'tujuanPelaporan' => self::TUJUAN_PELAPORAN,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'barang_id' => ['required', 'integer', 'exists:barang,id'],
            'tujuan_pelaporan' => ['required', 'in:' . implode(',', self::TUJUAN_PELAPORAN)],
            'deskripsi_kerusakan' => ['required', 'string', 'max:5000'],
            'tanggal_pengajuan' => ['required', 'date'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $photoFile = $request->file('foto');
        $storedPath = null;

        try {
            DB::transaction(function () use ($data, $request, $photoFile, &$storedPath): void {
                $order = MaintenanceOrder::create([
                    'pelapor_id' => $request->user()->id,
                    'judul' => $data['judul'],
                    'tujuan_pelaporan' => $data['tujuan_pelaporan'],
                    'status' => 'menunggu',
                    'tanggal_pengajuan' => $data['tanggal_pengajuan'],
                ]);
                $detail = $order->details()->create([
                    'barang_id' => $data['barang_id'],
                    'ruangan_pelapor_id' => $request->user()->ruangan_id,
                    'deskripsi_kerusakan' => $data['deskripsi_kerusakan'],
                ]);
                $roomIds = $request->user()->ruangan_id === null
                    ? []
                    : Ruangan::matchingIdsFor((int) $request->user()->ruangan_id);
                $matchingAssets = Asset::where('barang_id', $data['barang_id'])
                    ->whereIn('ruangan_id', $roomIds)
                    ->where('status', 'aktif')
                    ->get();
                if ($matchingAssets->count() === 1) {
                    $detail->update([
                        'asset_id' => $matchingAssets->first()->id,
                        'kondisi_asset_sebelum_order' => $matchingAssets->first()->kondisi,
                    ]);
                    $matchingAssets->first()->update(['kondisi' => 'rusak']);
                }
                MaintenanceOrderHistory::create([
                    'barang_order_perbaikan_id' => $order->id,
                    'changed_by_id' => $request->user()->id,
                    'status' => 'menunggu',
                    'keterangan' => 'Order "' . $data['judul'] . '" diajukan ke ' . $data['tujuan_pelaporan'] . '.',
                    'created_at' => now(),
                ]);

                if ($photoFile !== null) {
                    $yearFolder = Carbon::parse($data['tanggal_pengajuan'])->format('Y');
                    $storedPath = $photoFile->store('order-perbaikan/' . $yearFolder, 'public');
                    if ($storedPath === false) {
                        throw new \RuntimeException('Foto bukti gagal disimpan.');
                    }

                    $order->photos()->create([
                        'uploaded_by_id' => $request->user()->id,
                        'path' => $storedPath,
                        'original_name' => $photoFile->getClientOriginalName(),
                        'mime_type' => $photoFile->getMimeType(),
                        'file_size' => $photoFile->getSize(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $exception;
        }

        return redirect()->route('maintenance.orders.index')->with('success', 'Order perbaikan berhasil diajukan.');
    }

    public function show(Request $request, int $id): View
    {
        $canHandle = $request->routeIs('maintenance.repairs.*');
        $order = MaintenanceOrder::with([
            'details.barang', 'details.ruanganPelapor', 'details.asset.barang', 'details.asset.ruangan', 'photos', 'pelapor.pegawai', 'ditanganiOleh.pegawai',
            'repairs.details', 'repairs.teknisi.pegawai', 'repairs.histories.user', 'histories.changedBy',
        ])->findOrFail($id);
        $canReceive = $canHandle && $this->userCanReceive($request->user(), $order->tujuan_pelaporan);
        $canAct = $canReceive && ($order->ditangani_oleh_id === null || (int) $order->ditangani_oleh_id === (int) $request->user()->id);
        abort_unless(
            $canReceive
                || (int) $order->pelapor_id === (int) $request->user()->id,
            403,
        );

        return view('maintenance.orders.show', [
            'order' => $order,
            'canHandle' => $canAct,
            'candidateAssets' => $this->candidateAssets($order),
        ]);
    }

    public function photo(Request $request, int $orderId, int $photoId): BinaryFileResponse
    {
        $order = MaintenanceOrder::findOrFail($orderId);
        abort_unless($this->userCanReceive($request->user(), $order->tujuan_pelaporan)
            || (int) $order->pelapor_id === (int) $request->user()->id, 403);

        $photo = $order->photos()->findOrFail($photoId);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($photo->path), 404);

        return response()->file($disk->path($photo->path), [
            'Content-Type' => $photo->mime_type ?? 'application/octet-stream',
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('maintenance.perbaikan'), 403);

        $data = $request->validate([
            'status' => ['required', 'in:diproses,selesai,ditolak'],
            'tindakan_perbaikan' => ['nullable', 'required_if:status,selesai', 'string', 'max:5000'],
            'tanggal_perbaikan' => ['nullable', 'date'],
            'biaya' => ['nullable', 'numeric', 'min:0'],
            'hasil_perbaikan' => ['nullable', 'string', 'max:5000'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'asset_id' => ['nullable', 'integer', 'exists:asset,id'],
        ]);

        DB::transaction(function () use ($data, $request, $id): void {
            $order = MaintenanceOrder::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($this->userCanReceive($request->user(), $order->tujuan_pelaporan), 403, 'Order hanya dapat ditangani petugas pada unit tujuan.');
            abort_unless($order->ditangani_oleh_id === null || (int) $order->ditangani_oleh_id === (int) $request->user()->id, 403, 'Order sudah diambil oleh petugas lain.');
            abort_if(in_array($order->status, ['selesai', 'ditolak'], true), 422, 'Order yang sudah selesai atau ditolak tidak dapat diubah.');
            abort_if($order->status === 'menunggu' && $data['status'] === 'selesai', 422, 'Order harus diterima dan diproses sebelum diselesaikan.');
            abort_if($order->status === 'diproses' && $data['status'] === 'ditolak', 422, 'Order yang sudah diterima tidak dapat ditolak.');

            $detail = $order->details()->first();
            $candidateAssets = $this->candidateAssets($order);
            if ($data['status'] === 'diproses' && $order->status === 'menunggu' && $candidateAssets->isNotEmpty()) {
                $selectedAssetId = $data['asset_id'] ?? $detail?->asset_id;
                abort_if($selectedAssetId === null, 422, 'Pilih unit asset yang dilaporkan sebelum menerima order.');
                abort_unless($candidateAssets->contains('id', (int) $selectedAssetId), 422, 'Asset yang dipilih tidak cocok dengan barang dan ruangan pelapor.');
                $selectedAsset = $candidateAssets->firstWhere('id', (int) $selectedAssetId);
                $detail?->update([
                    'asset_id' => (int) $selectedAssetId,
                    'kondisi_asset_sebelum_order' => $detail->asset_id !== null
                        ? $detail->kondisi_asset_sebelum_order
                        : $selectedAsset?->kondisi,
                ]);
            }

            $oldStatus = $order->status;
            $order->update([
                'status' => $data['status'],
                'ditangani_oleh_id' => $order->ditangani_oleh_id ?? $request->user()->id,
                'tanggal_selesai' => $data['status'] === 'selesai' ? ($data['tanggal_perbaikan'] ?? now()) : null,
            ]);

            if (in_array($data['status'], ['diproses', 'selesai'], true)) {
                $repair = AssetRepair::firstOrNew(['barang_order_perbaikan_id' => $order->id]);
                if (!$repair->exists) {
                    $repair->teknisi_user_id = $request->user()->id;
                    $repair->ditugaskan_oleh_id = $request->user()->id;
                    $repair->tanggal_mulai = now();
                }
                $repair->status = $data['status'];
                $repair->tanggal_selesai = $data['status'] === 'selesai' ? ($data['tanggal_perbaikan'] ?? now()) : null;
                $repair->save();

                if (filled($data['tindakan_perbaikan'] ?? null)) {
                    AssetRepairDetail::create([
                        'barang_perbaikan_id' => $repair->id,
                        'tindakan_perbaikan' => $data['tindakan_perbaikan'],
                        'tanggal_perbaikan' => $data['tanggal_perbaikan'] ?? now(),
                        'biaya' => $data['biaya'] ?? null,
                        'hasil_perbaikan' => $data['hasil_perbaikan'] ?? null,
                        'keterangan' => $data['keterangan'] ?? null,
                    ]);
                }
                AssetRepairHistory::create([
                    'barang_perbaikan_id' => $repair->id,
                    'user_id' => $request->user()->id,
                    'status' => $data['status'],
                    'catatan' => $data['keterangan'] ?? $data['tindakan_perbaikan'] ?? null,
                    'created_at' => now(),
                ]);
            }

            if ($oldStatus !== $data['status']) {
                MaintenanceOrderHistory::create([
                    'barang_order_perbaikan_id' => $order->id,
                    'changed_by_id' => $request->user()->id,
                    'status' => $data['status'],
                    'keterangan' => $data['keterangan'] ?? null,
                    'created_at' => now(),
                ]);
            }

            if ($data['status'] === 'diproses') {
                $order->details()->with('asset')->get()->each(fn ($detail) => $detail->asset?->update(['kondisi' => 'perlu_perbaikan']));
            }
            if ($data['status'] === 'selesai') {
                $order->details()->with('asset')->get()->each(fn ($detail) => $detail->asset?->update(['kondisi' => 'baik']));
            }
            if ($data['status'] === 'ditolak' && $oldStatus === 'menunggu') {
                $order->details()->with('asset')->get()->each(function ($detail): void {
                    if ($detail->asset !== null && $detail->kondisi_asset_sebelum_order !== null) {
                        $detail->asset->update(['kondisi' => $detail->kondisi_asset_sebelum_order]);
                    }
                });
            }
        });

        return redirect()->route('maintenance.orders.show', $id)->with('success', 'Status dan riwayat perbaikan berhasil diperbarui.');
    }

    private function userCanReceive($user, ?string $destination): bool
    {
        if ($user->unit_id === null || $destination === null) {
            return false;
        }

        return DB::table('units')->where('id', $user->unit_id)
            ->whereRaw('UPPER(nama_unit) = ?', [strtoupper($destination)])->exists();
    }

    private function destinationsFor($user): array
    {
        return DB::table('units')->where('id', $user->unit_id)
            ->pluck('nama_unit')->map(fn ($name) => strtoupper($name))->all();
    }

    private function candidateAssets(MaintenanceOrder $order)
    {
        $detail = $order->details->first();
        if ($detail === null || $detail->barang_id === null || $detail->ruangan_pelapor_id === null) {
            return collect();
        }

        return Asset::with(['detail', 'ruangan'])->where('barang_id', $detail->barang_id)
            ->whereIn('ruangan_id', Ruangan::matchingIdsFor((int) $detail->ruangan_pelapor_id))
            ->where('status', 'aktif')->orderBy('id')->get();
    }
}
