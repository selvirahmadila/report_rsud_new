@extends('layouts.app')

@section('title', 'Dashboard Admin - Layanan Pelaporan')

@section('content')
<div class="topbar">
    <div>
        <h1>Dashboard Admin</h1>
        <p>Ringkasan laporan yang dikirim oleh pengguna.</p>
    </div>
</div>

<div class="admin-dashboard-cards admin-statistics">
    <a href="{{ route('admin.reports.index') }}" class="card dashboard-card-link"><h3>Total Laporan</h3><div class="number">{{ $totalLaporan }}</div></a>
    <a href="{{ route('admin.reports.index', ['status' => 'menunggu']) }}" class="card dashboard-card-link"><h3>Menunggu</h3><div class="number">{{ $menunggu }}</div></a>
    <a href="{{ route('admin.reports.index', ['status' => 'diproses']) }}" class="card dashboard-card-link"><h3>Diproses</h3><div class="number">{{ $diproses }}</div></a>
    <a href="{{ route('admin.reports.index', ['status' => 'selesai']) }}" class="card dashboard-card-link"><h3>Selesai</h3><div class="number">{{ $selesai }}</div></a>
    <a href="{{ route('admin.reports.index', ['status' => 'dibatalkan']) }}" class="card dashboard-card-link"><h3>Dibatalkan</h3><div class="number">{{ $dibatalkan }}</div></a>
</div>

<section class="account-management-card">
    <div class="account-management-header">
        <div><h2>Administrasi Sistem</h2><p>Kelola data pegawai dan akses akun dari area admin.</p></div>
    </div>
    <div class="admin-monitoring-metrics">
        <a href="{{ route('admin.pegawai.index') }}" class="admin-monitoring-metric">
            <span class="admin-metric-icon metric-service">♙</span>
            <span><strong>{{ $totalPegawai }}</strong><small>Data Pegawai</small></span>
        </a>
        <a href="{{ route('admin.users.index') }}" class="admin-monitoring-metric">
            <span class="admin-metric-icon metric-infrastructure">☷</span>
            <span><strong>{{ $totalAkun }}</strong><small>Akun Layanan Pelaporan</small></span>
        </a>
        <a href="{{ route('admin.users.create') }}" class="admin-monitoring-metric">
            <span class="admin-metric-icon metric-infrastructure">+</span>
            <span><strong>Buat akun</strong><small>Daftarkan pegawai</small></span>
        </a>
    </div>
</section>

<section class="admin-monitoring">
    <div class="admin-monitoring-heading">
        <div>
            <h2>Monitoring &amp; Statistik</h2>
            <p>Pantau jenis, status, ruangan, dan tren laporan dalam 12 bulan terakhir.</p>
        </div>
        <a href="{{ route('admin.reports.index') }}">Buka semua laporan</a>
    </div>

    <div class="admin-monitoring-metrics">
        <a href="{{ route('admin.reports.index', ['jenis_laporan' => 'pelayanan']) }}" class="admin-monitoring-metric">
            <span class="admin-metric-icon metric-service">+</span>
            <span><strong>{{ $pelayanan }}</strong><small>Laporan Pelayanan</small></span>
        </a>
        <a href="{{ route('admin.reports.index', ['jenis_laporan' => 'infrastruktur']) }}" class="admin-monitoring-metric">
            <span class="admin-metric-icon metric-infrastructure">⌂</span>
            <span><strong>{{ $infrastruktur }}</strong><small>Laporan Infrastruktur</small></span>
        </a>
        <a href="{{ route('admin.reports.index', ['ruangan' => 'unassigned']) }}" class="admin-monitoring-metric">
            <span class="admin-metric-icon metric-infrastructure">!</span>
            <span><strong>{{ $reportsWithoutRoom }}</strong><small>Ruangan Belum Ditentukan</small></span>
        </a>
    </div>

    <div class="admin-monitoring-grid">
        <article class="admin-chart-card admin-chart-card-wide">
            <div class="admin-chart-heading">
                <div><h3>Tren Laporan Bulanan</h3><p>Total laporan dibuat per bulan</p></div>
                <span class="admin-chart-total">{{ $totalLaporan }} total</span>
            </div>
            <div class="admin-month-chart" role="img" aria-label="Grafik jumlah laporan per bulan dalam 12 bulan terakhir">
                @foreach ($monthlyTrend as $month)
                    @php($barHeight = $month['total'] > 0 ? max(7, round(($month['total'] / $monthlyMaximum) * 100)) : 3)
                    <div class="admin-month-column" title="{{ $month['label'] }}: {{ $month['total'] }} laporan">
                        <strong>{{ $month['total'] }}</strong>
                        <div class="admin-month-track"><span style="height: {{ $barHeight }}%"></span></div>
                        <small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="admin-chart-card">
            <div class="admin-chart-heading">
                <div><h3>Laporan per Status</h3><p>Pilih status untuk melihat rinciannya</p></div>
            </div>
            <div class="admin-stat-bars">
                @foreach ($statusStatistics as $statistic)
                    <a href="{{ route('admin.reports.index', ['status' => $statistic['status']]) }}" class="admin-stat-bar-row">
                        <span class="admin-stat-bar-label"><strong>{{ $statistic['label'] }}</strong><b>{{ $statistic['total'] }}</b></span>
                        <span class="admin-stat-bar-track"><span class="status-bar-{{ $statistic['status'] }}" style="width: {{ $statistic['percentage'] }}%"></span></span>
                    </a>
                @endforeach
            </div>
        </article>

        <article class="admin-chart-card">
            <div class="admin-chart-heading">
                <div><h3>Laporan per Ruangan</h3><p>8 ruangan dengan laporan terbanyak</p></div>
            </div>
            @if ($roomStatistics->isNotEmpty())
                <div class="admin-stat-bars">
                    @foreach ($roomStatistics as $room)
                        <a href="{{ route('admin.reports.index', ['ruangan' => $room['name']]) }}" class="admin-stat-bar-row">
                            <span class="admin-stat-bar-label"><strong title="{{ $room['name'] }}">{{ $room['name'] }}</strong><b>{{ $room['total'] }}</b></span>
                            <span class="admin-stat-bar-track"><span class="room-bar" style="width: {{ $room['percentage'] }}%"></span></span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="admin-chart-empty">Belum ada laporan untuk ditampilkan.</p>
            @endif
        </article>

    </div>
</section>

<section class="admin-monitoring">
    <div class="admin-monitoring-heading">
        <div><h2>Inventaris &amp; Pemeliharaan</h2><p>Pantau aset, kondisi barang, serta biaya perbaikannya.</p></div>
        <a href="{{ route('admin.inventory.index') }}">Kelola barang</a>
    </div>
    <div class="admin-monitoring-metrics">
        <a href="{{ route('admin.inventory.index') }}" class="admin-monitoring-metric"><span class="admin-metric-icon metric-service">▤</span><span><strong>{{ $totalBarang }}</strong><small>Total Barang</small></span></a>
        <a href="{{ route('admin.reports.index', ['barang_rusak' => 1]) }}" class="admin-monitoring-metric"><span class="admin-metric-icon metric-infrastructure">!</span><span><strong>{{ $laporanBarangRusakAktif }}</strong><small>Barang Rusak Dilaporkan</small></span></a>
        <a href="{{ route('admin.inventory.maintenance') }}" class="admin-monitoring-metric"><span class="admin-metric-icon metric-infrastructure">Rp</span><span><strong>Rp {{ number_format((float) $totalBiayaPerbaikan, 0, ',', '.') }}</strong><small>Total Biaya Perbaikan</small></span></a>
    </div>
</section>

<section class="account-management-card">
    <div class="account-management-header">
        <div><h2>Laporan Terbaru</h2><p>Pantau laporan dan lihat status tindak lanjut.</p></div>
        <a href="{{ route('admin.reports.index') }}">Lihat semua laporan</a>
    </div>
    <div class="table-wrapper">
        <table class="account-table">
            <thead><tr><th>ID</th><th>Judul</th><th>Deskripsi</th><th>Pelapor</th><th>Ruangan</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($laporanTerbaru as $report)
                    <tr>
                        <td>#{{ $report->id }}</td>
                        <td>{{ $report->judul }}</td>
                        <td title="{{ $report->deskripsi }}">{{ Str::limit($report->deskripsi, 60) }}</td>
                        <td>{{ $report->user?->name ?? 'Akun tidak ditemukan' }}</td>
                        <td>{{ $report->ruangan }}</td>
                        <td>{{ ucfirst($report->status) }}</td>
                        <td>{{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</td>
                        <td><a href="{{ route('admin.reports.show', $report->id) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8">Belum ada laporan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
