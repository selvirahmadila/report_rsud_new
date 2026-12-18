<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Barang;
use App\Models\Ruangan;
use App\Services\ReportPhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Menampilkan semua laporan milik user.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => 'nullable|in:menunggu,diproses,selesai,dibatalkan',
        ]);

        $reports = Report::with(['barang', 'room', 'handler.pegawai'])->where('user_id', Auth::id())
            ->when($filters['status'] ?? null, function ($query, string $status): void {
                $query->where('status', $status);
            })
            ->latest('created_at')
            ->get();

        return view('user.reports.index', [
            'reports' => $reports,
            'status' => $filters['status'] ?? '',
            'placementRoom' => $request->user()->ruangan,
        ]);
    }

    /**
     * Menampilkan form buat laporan.
     */
    public function create(Request $request): View
    {
        $selection = $request->validate([
            'barang_id' => ['nullable', 'integer', 'exists:barang,id'],
        ]);
        $selectedBarang = isset($selection['barang_id'])
            ? Barang::whereKey($selection['barang_id'])->where('kondisi', '!=', 'tidak_aktif')->first()
            : null;
        $user = Auth::user();
        $roomId = $user->ruangan_id;

        return view('user.reports.create', [
            'user' => $user,
            'ruangan' => Ruangan::options(),
            'selectedRoomId' => $roomId === null
                ? null
                : Ruangan::canonicalIdFor((int) $roomId),
            'selectedBarangId' => $selectedBarang?->id,
            'barang' => Barang::with(['kategori', 'subkategori', 'ruangan'])->where('kondisi', '!=', 'tidak_aktif')
                ->orderBy('nama_barang')->get(),
        ]);
    }

    /**
     * Menyimpan laporan baru.
     */
    public function store(Request $request, ReportPhotoStorage $photoStorage): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_laporan' => 'required|in:pelayanan,infrastruktur',
            'judul' => 'required|string|max:150',
            'ruangan' => 'required|exists:ruangan,id',
            'barang_id' => 'nullable|integer|exists:barang,id',
            'deskripsi' => 'required|string|max:5000',
            'foto' => 'nullable|image|max:2048',
        ]);

        if (!empty($validated['barang_id']) && Barang::whereKey($validated['barang_id'])->where('kondisi', 'tidak_aktif')->exists()) {
            return back()->withInput()->withErrors(['barang_id' => 'Barang tidak aktif dan tidak dapat dipilih untuk laporan baru.']);
        }

        $validated['user_id'] = Auth::id();
        $validated['status'] = 'menunggu';
        $roomId = Ruangan::canonicalIdFor((int) $validated['ruangan']);
        $room = Ruangan::findOrFail($roomId);
        $validated['ruangan_id'] = $roomId;
        $validated['ruangan'] = $room->nama_ruangan;

        if ($request->hasFile('foto')) {
            $year = now('Asia/Jakarta')->format('Y');
            $validated['foto'] = $photoStorage->store($request->file('foto'), 'reports/' . $year);
        }

        DB::transaction(function () use ($validated): void {
            $report = Report::create($validated);
            $report->statusHistories()->create([
                'status' => 'menunggu',
                'changed_by_id' => Auth::id(),
                'created_at' => now('Asia/Jakarta'),
            ]);
        });

        return redirect()
            ->route('user.dashboard')
            ->with('success', 'Laporan berhasil dikirim.');
    }

    /**
     * Menampilkan detail laporan.
     */
    public function show(int $id): View
    {
        $report = Report::with([
            'statusHistories.changedBy.pegawai', 'actions.user.pegawai', 'handler.pegawai', 'user.ruangan', 'room', 'barang',
            'historiPerbaikan.penanggungJawab.pegawai', 'historiPerbaikan.dicatatOleh',
        ])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('user.reports.show', [
            'report' => $report,
        ]);
    }

    /**
     * Menampilkan form edit laporan.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $report = Report::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($report->status !== 'menunggu') {
            return redirect()
                ->route('user.reports.show', $report->id)
                ->with('error', 'Laporan tidak dapat diedit karena sudah diproses.');
        }

        return view('user.reports.edit', [
            'report' => $report,
            'ruangan' => Ruangan::options(),
            'barang' => Barang::with(['kategori', 'subkategori', 'ruangan'])
                ->where(function ($query) use ($report): void {
                    $query->where('kondisi', '!=', 'tidak_aktif')
                        ->orWhereKey($report->barang_id);
                })
                ->orderBy('nama_barang')->get(),
            'selectedRoomId' => $report->ruangan_id
                ? Ruangan::canonicalIdFor($report->ruangan_id)
                : Ruangan::where('nama_ruangan', $report->ruangan)->min('id'),
        ]);
    }

    /**
     * Memperbarui laporan.
     */
    public function update(Request $request, int $id, ReportPhotoStorage $photoStorage): RedirectResponse
    {
        $report = Report::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($report->status !== 'menunggu') {
            return redirect()
                ->route('user.reports.show', $report->id)
                ->with('error', 'Laporan tidak dapat diedit karena sudah diproses.');
        }

        $validated = $request->validate([
            'jenis_laporan' => 'required|in:pelayanan,infrastruktur',
            'judul' => 'required|string|max:150',
            'ruangan' => 'required|exists:ruangan,id',
            'barang_id' => 'nullable|integer|exists:barang,id',
            'deskripsi' => 'required|string|max:5000',
            'foto' => 'nullable|image|max:2048',
        ]);

        if (!empty($validated['barang_id'])
            && (int) $validated['barang_id'] !== (int) $report->barang_id
            && Barang::whereKey($validated['barang_id'])->where('kondisi', 'tidak_aktif')->exists()) {
            return back()->withInput()->withErrors(['barang_id' => 'Barang tidak aktif dan tidak dapat dipilih untuk laporan ini.']);
        }

        $roomId = Ruangan::canonicalIdFor((int) $validated['ruangan']);
        $room = Ruangan::findOrFail($roomId);
        $validated['ruangan_id'] = $roomId;
        $validated['ruangan'] = $room->nama_ruangan;

        $previousPhoto = null;
        if ($request->hasFile('foto')) {
            $year = now('Asia/Jakarta')->format('Y');
            $previousPhoto = $report->foto;
            $validated['foto'] = $photoStorage->store($request->file('foto'), 'reports/' . $year);
        }

        $report->update($validated);
        if ($previousPhoto !== null) {
            $photoStorage->delete($previousPhoto);
        }

        return redirect()
            ->route('user.reports.show', $report->id)
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    public function cancel(int $id): RedirectResponse
    {
        $report = Report::where('user_id', Auth::id())
            ->where('status', 'menunggu')
            ->findOrFail($id);

        DB::transaction(function () use ($report): void {
            $report->update(['status' => 'dibatalkan']);
            $report->statusHistories()->create([
                'status' => 'dibatalkan',
                'changed_by_id' => Auth::id(),
                'created_at' => now('Asia/Jakarta'),
            ]);
        });

        return redirect()
            ->route('user.reports.index')
            ->with('success', 'Laporan berhasil dibatalkan.');
    }

}
