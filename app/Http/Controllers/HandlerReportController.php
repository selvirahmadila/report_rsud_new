<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Barang;
use App\Models\HistoriPerbaikanBarang;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\ReportPhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HandlerReportController extends Controller
{
    public function index(Request $request): View
    {
        $handler = $this->authorizedHandler($request);
        $roomIds = Ruangan::matchingIdsFor((int) $handler->ruangan_id);
        $filters = $request->validate([
            'status' => ['nullable', 'in:menunggu,diproses,selesai'],
        ]);
        $reports = Report::with(['user', 'room', 'handler.pegawai', 'barang'])
            ->whereIn('ruangan_id', $roomIds)
            ->where('status', '!=', 'dibatalkan')
            ->when($filters['status'] ?? null, function ($query, string $status): void {
                $query->where('status', $status);
            })
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('user.handling.index', [
            'reports' => $reports,
            'statusFilter' => $filters['status'] ?? '',
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $handler = $request->user();
        $roomIds = $handler->ruangan_id === null
            ? []
            : Ruangan::matchingIdsFor((int) $handler->ruangan_id);
        $report = Report::with([
            'user', 'room', 'handler', 'barang.penanggungJawab', 'statusHistories.changedBy.pegawai',
            'actions.user', 'historiPerbaikan.penanggungJawab.pegawai', 'historiPerbaikan.dicatatOleh',
        ])
            ->where(function ($query) use ($roomIds, $handler): void {
                $query->whereIn('ruangan_id', $roomIds)->orWhere('penindak_id', $handler->id);
            })
            ->findOrFail($id);

        $financialRecord = $report->actions->whereNotNull('biaya_perbaikan')->last()
            ?? $report->historiPerbaikan->last();

        return view('user.handling.show', [
            'report' => $report,
            'financialRecord' => $financialRecord,
        ]);
    }

    public function history(Request $request): View
    {
        $handler = $request->user();
        $reports = Report::with([
            'user', 'room', 'barang', 'statusHistories.changedBy.pegawai', 'actions.user.pegawai',
            'historiPerbaikan.penanggungJawab.pegawai', 'historiPerbaikan.dicatatOleh',
        ])
            ->where('penindak_id', $handler->id)
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('user.handling.history', ['reports' => $reports]);
    }

    public function claim(Request $request, int $id): RedirectResponse
    {
        $handler = $this->authorizedHandler($request);
        $roomIds = Ruangan::matchingIdsFor((int) $handler->ruangan_id);

        $claimed = DB::transaction(function () use ($handler, $id, $roomIds): bool {
            $report = Report::query()
                ->whereIn('ruangan_id', $roomIds)
                ->lockForUpdate()
                ->findOrFail($id);

            if (!in_array($report->status, ['menunggu', 'diproses'], true) || $report->penindak_id !== null) {
                return false;
            }

            $report->update([
                'status' => 'diproses',
                'penindak_id' => $handler->id,
            ]);
            $report->statusHistories()->create([
                'status' => 'diproses',
                'changed_by_id' => $handler->id,
                'created_at' => now('Asia/Jakarta'),
            ]);
            $report->actions()->create([
                'user_id' => $handler->id,
                'aksi' => 'diambil',
                'status' => 'diproses',
                'catatan' => 'Laporan diambil untuk ditangani.',
            ]);

            if ($report->barang_id !== null) {
                $barang = Barang::query()->lockForUpdate()->findOrFail($report->barang_id);
                $barang->update([
                    'penanggung_jawab_id' => $handler->id,
                    'kondisi' => $barang->kondisi === 'baik' ? 'rusak' : $barang->kondisi,
                ]);

                $repairHistory = HistoriPerbaikanBarang::query()
                    ->where('report_id', $report->id)
                    ->first();

                if ($repairHistory) {
                    $repairHistory->update([
                        'barang_id' => $barang->id,
                        'penanggung_jawab_id' => $handler->id,
                    ]);
                } else {
                    HistoriPerbaikanBarang::create([
                        'barang_id' => $barang->id,
                        'report_id' => $report->id,
                        'dicatat_oleh_id' => $handler->id,
                        'penanggung_jawab_id' => $handler->id,
                        'deskripsi_kerusakan' => $report->deskripsi,
                        'status' => 'dilaporkan',
                        'tanggal_lapor' => $report->created_at ?? now(),
                        'catatan' => 'Histori dibuat otomatis saat laporan diambil untuk ditangani.',
                    ]);
                }
            }

            return true;
        });

        return redirect()->route('user.handling.show', $id)->with(
            $claimed ? 'success' : 'error',
            $claimed ? 'Laporan berhasil diambil.' : 'Laporan sudah diambil atau tidak lagi menunggu.'
        );
    }

    public function update(Request $request, int $id, ReportPhotoStorage $photoStorage): RedirectResponse
    {
        $handler = $this->authorizedHandler($request);
        $validated = $request->validate([
            'status' => ['required', 'in:diproses,selesai'],
            'catatan' => ['nullable', 'string', 'max:5000'],
            'foto' => ['nullable', 'image', 'max:2048'],
            'biaya_perbaikan' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'sumber_dana' => ['nullable', 'string', 'max:150'],
        ]);

        $photoPath = $request->hasFile('foto')
            ? $photoStorage->store(
                $request->file('foto'),
                'report-actions/' . now('Asia/Jakarta')->format('Y'),
            )
            : null;

        $roomIds = Ruangan::matchingIdsFor((int) $handler->ruangan_id);

        DB::transaction(function () use ($handler, $id, $validated, $photoPath, $roomIds): void {
            $report = Report::query()
                ->whereIn('ruangan_id', $roomIds)
                ->where('penindak_id', $handler->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($report->status === 'selesai') {
                abort(403, 'Laporan yang sudah selesai tidak dapat diubah.');
            }

            $statusChanged = $report->status !== $validated['status'];
            if ($statusChanged) {
                $report->update(['status' => $validated['status']]);
                $report->statusHistories()->create([
                    'status' => $validated['status'],
                    'changed_by_id' => $handler->id,
                    'created_at' => now('Asia/Jakarta'),
                ]);

                if ($validated['status'] === 'selesai') {
                    $repairHistory = HistoriPerbaikanBarang::query()
                        ->where('report_id', $report->id)
                        ->latest('created_at')
                        ->first();

                    if ($repairHistory && in_array($repairHistory->status, ['dilaporkan', 'dalam_perbaikan'], true)) {
                        $isLatestRepair = (int) HistoriPerbaikanBarang::query()
                            ->where('barang_id', $repairHistory->barang_id)
                            ->orderByDesc('created_at')
                            ->orderByDesc('id')
                            ->value('id') === $repairHistory->id;

                        $repairHistory->update([
                            'status' => 'selesai',
                            'tanggal_perbaikan' => $repairHistory->tanggal_perbaikan ?? now(),
                        ]);

                        if ($isLatestRepair) {
                            Barang::whereKey($repairHistory->barang_id)->update(['kondisi' => 'baik']);
                        }
                    }
                }
            }

            $hasRepairFinancials = filled($validated['biaya_perbaikan'] ?? null)
                || filled($validated['sumber_dana'] ?? null);

            if (filled($validated['catatan'] ?? null) || $photoPath !== null || $statusChanged || $hasRepairFinancials) {
                $report->actions()->create([
                    'user_id' => $handler->id,
                    'aksi' => $statusChanged ? 'status' : 'catatan',
                    'status' => $statusChanged ? $validated['status'] : null,
                    'catatan' => $validated['catatan'] ?? null,
                    'foto' => $photoPath,
                    'biaya_perbaikan' => $validated['biaya_perbaikan'] ?? null,
                    'sumber_dana' => $validated['sumber_dana'] ?? null,
                ]);
            }

            if ($hasRepairFinancials && $report->barang_id !== null) {
                $repairHistory = HistoriPerbaikanBarang::query()
                    ->where('report_id', $report->id)
                    ->latest('created_at')
                    ->first();

                if ($repairHistory) {
                    $repairHistory->update([
                        'biaya_perbaikan' => $validated['biaya_perbaikan'] ?? $repairHistory->biaya_perbaikan,
                        'sumber_dana' => $validated['sumber_dana'] ?? $repairHistory->sumber_dana,
                    ]);
                }
            }
        });

        return redirect()->route('user.handling.show', $id)->with('success', 'Penanganan laporan berhasil disimpan.');
    }

    private function authorizedHandler(Request $request): User
    {
        $handler = $request->user();

        abort_unless($handler->ruangan_id !== null, 403);

        return $handler;
    }
}
