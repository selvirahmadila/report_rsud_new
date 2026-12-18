<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Ruangan;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $userId = $user->id;

        $totalLaporan = Report::where('user_id', $userId)->count();

        $menunggu = Report::where('user_id', $userId)
            ->where('status', 'menunggu')
            ->count();

        $diproses = Report::where('user_id', $userId)
            ->where('status', 'diproses')
            ->count();

        $selesai = Report::where('user_id', $userId)
            ->where('status', 'selesai')
            ->count();

        $dibatalkan = Report::where('user_id', $userId)
            ->where('status', 'dibatalkan')
            ->count();

        $roomIds = $user->ruangan_id === null
            ? []
            : Ruangan::matchingIdsFor((int) $user->ruangan_id);
        $laporanMasuk = Report::query()->whereIn('ruangan_id', $roomIds);
        $laporanMasukTotal = $user->ruangan_id === null
            ? 0
            : (clone $laporanMasuk)->whereIn('status', ['menunggu', 'diproses', 'selesai'])->count();
        $laporanMasukMenunggu = $user->ruangan_id === null
            ? 0
            : (clone $laporanMasuk)->where('status', 'menunggu')->count();
        $laporanMasukDiproses = $user->ruangan_id === null
            ? 0
            : (clone $laporanMasuk)->where('status', 'diproses')->count();
        $laporanMasukSelesai = $user->ruangan_id === null
            ? 0
            : (clone $laporanMasuk)->where('status', 'selesai')->count();

        $laporanTerbaru = Report::where('user_id', $userId)
            ->latest('created_at')
            ->take(5)
            ->get();

        return view('user.dashboard', [
            'user' => $user,
            'totalLaporan' => $totalLaporan,
            'menunggu' => $menunggu,
            'diproses' => $diproses,
            'selesai' => $selesai,
            'dibatalkan' => $dibatalkan,
            'laporanMasukTotal' => $laporanMasukTotal,
            'laporanMasukMenunggu' => $laporanMasukMenunggu,
            'laporanMasukDiproses' => $laporanMasukDiproses,
            'laporanMasukSelesai' => $laporanMasukSelesai,
            'laporanTerbaru' => $laporanTerbaru,
        ]);
    }
}
