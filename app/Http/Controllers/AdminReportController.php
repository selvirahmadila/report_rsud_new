<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => 'nullable|in:menunggu,diproses,selesai,dibatalkan',
            'jenis_laporan' => 'nullable|in:pelayanan,infrastruktur',
            'ruangan' => 'nullable|string|max:100',
            'search' => 'nullable|string|max:100',
            'barang_rusak' => 'nullable|in:1',
            'periode' => 'nullable|in:hari,bulan,tahun',
            'tanggal' => 'nullable|required_if:periode,hari|date_format:Y-m-d',
            'bulan' => 'nullable|required_if:periode,bulan|date_format:Y-m',
            'tahun' => 'nullable|required_if:periode,tahun|integer|between:2000,2100',
        ]);
        $isSuperUser = (bool) $request->user()->is_super_user;

        $reports = Report::with(['user.ruangan', 'room', 'barang', 'handler.pegawai'])
            ->when($isSuperUser && ($filters['periode'] ?? null) === 'hari', function ($query) use ($filters): void {
                $query->whereDate('created_at', $filters['tanggal']);
            })
            ->when($isSuperUser && ($filters['periode'] ?? null) === 'bulan', function ($query) use ($filters): void {
                [$year, $month] = explode('-', $filters['bulan']);
                $query->whereYear('created_at', (int) $year)->whereMonth('created_at', (int) $month);
            })
            ->when($isSuperUser && ($filters['periode'] ?? null) === 'tahun', function ($query) use ($filters): void {
                $query->whereYear('created_at', (int) $filters['tahun']);
            })
            ->when($request->boolean('barang_rusak'), function ($query): void {
                $query->whereNotNull('barang_id')
                    ->whereIn('status', ['menunggu', 'diproses']);
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                $query->where('status', $request->query('status'));
            })
            ->when($request->filled('jenis_laporan'), function ($query) use ($request): void {
                $query->where('jenis_laporan', $request->query('jenis_laporan'));
            })
            ->when($request->filled('ruangan'), function ($query) use ($request): void {
                if ($request->query('ruangan') === 'unassigned') {
                    $query->whereNull('ruangan_id');
                } else {
                    $query->where('ruangan', $request->query('ruangan'));
                }
            })
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = trim((string) $request->query('search'));

                $query->where(function ($reportQuery) use ($search): void {
                    $reportQuery
                        ->where('judul', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search): void {
                            $userQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('username', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports.index', [
            'reports' => $reports,
            'barangRusakFilter' => $request->boolean('barang_rusak'),
            'isSuperUser' => $isSuperUser,
            'ruanganOptions' => Ruangan::query()
                ->orderBy('nama_ruangan')
                ->distinct()
                ->pluck('nama_ruangan'),
            'ruangan' => Ruangan::options(),
        ]);
    }

    public function show(int $id): View
    {
        return view('admin.reports.show', [
            'report' => Report::with([
                'user', 'room', 'barang', 'handler.pegawai', 'statusHistories.changedBy.pegawai', 'actions.user.pegawai',
                'historiPerbaikan.penanggungJawab.pegawai', 'historiPerbaikan.dicatatOleh',
            ])->findOrFail($id),
            'ruangan' => Ruangan::options(),
        ]);
    }

}
