<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\Barang;
use App\Models\HistoriPerbaikanBarang;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $firstMonth = now()->startOfMonth()->subMonths(11);
        $totalLaporan = Report::count();
        $menunggu = Report::where('status', 'menunggu')->count();
        $diproses = Report::where('status', 'diproses')->count();
        $selesai = Report::where('status', 'selesai')->count();
        $dibatalkan = Report::where('status', 'dibatalkan')->count();
        $monthlyCounts = Report::query()
            ->where('created_at', '>=', $firstMonth)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, COUNT(*) as total")
            ->groupBy('month_key')
            ->pluck('total', 'month_key');

        $monthlyTrend = collect(range(0, 11))
            ->map(function (int $offset) use ($firstMonth, $monthlyCounts): array {
                $month = $firstMonth->copy()->addMonths($offset);
                $monthKey = $month->format('Y-m');

                return [
                    'label' => $month->format('m/y'),
                    'total' => (int) ($monthlyCounts[$monthKey] ?? 0),
                ];
            });

        $roomStatistics = Report::query()
            ->select('ruangan')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('ruangan')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn (Report $report): array => [
                'name' => $report->ruangan,
                'total' => (int) $report->total,
                'percentage' => $totalLaporan > 0
                    ? round(((int) $report->total / $totalLaporan) * 100)
                    : 0,
            ]);

        $statusStatistics = collect([
            ['label' => 'Menunggu', 'status' => 'menunggu', 'total' => $menunggu],
            ['label' => 'Diproses', 'status' => 'diproses', 'total' => $diproses],
            ['label' => 'Selesai', 'status' => 'selesai', 'total' => $selesai],
            ['label' => 'Dibatalkan', 'status' => 'dibatalkan', 'total' => $dibatalkan],
        ])->map(function (array $statistic) use ($totalLaporan): array {
            $statistic['percentage'] = $totalLaporan > 0
                ? round(($statistic['total'] / $totalLaporan) * 100)
                : 0;

            return $statistic;
        });

        return view('admin.dashboard', [
            'totalLaporan' => $totalLaporan,
            'totalPegawai' => Pegawai::count(),
            'totalAkun' => User::count(),
            'menunggu' => $menunggu,
            'diproses' => $diproses,
            'selesai' => $selesai,
            'dibatalkan' => $dibatalkan,
            'pelayanan' => Report::where('jenis_laporan', 'pelayanan')->count(),
            'infrastruktur' => Report::where('jenis_laporan', 'infrastruktur')->count(),
            'monthlyTrend' => $monthlyTrend,
            'monthlyMaximum' => max(1, (int) $monthlyTrend->max('total')),
            'roomStatistics' => $roomStatistics,
            'reportsWithoutRoom' => Report::whereNull('ruangan_id')->count(),
            'totalBarang' => Barang::count(),
            'laporanBarangRusakAktif' => Report::query()
                ->whereNotNull('barang_id')
                ->whereIn('status', ['menunggu', 'diproses'])
                ->count(),
            'totalBiayaPerbaikan' => HistoriPerbaikanBarang::sum('biaya_perbaikan'),
            'statusStatistics' => $statusStatistics,
            'laporanTerbaru' => Report::with('user')
                ->latest('created_at')
                ->take(8)
                ->get(),
        ]);
    }
}
