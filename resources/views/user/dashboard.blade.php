@extends('layouts.app')

@section('title', 'Dashboard - Layanan Pelaporan')

@section('content')

<!-- =========================
     TOPBAR
========================= -->

<div class="dashboard-topbar">

    <div>

        <h1>
            Dashboard
        </h1>

        <p>
            Ringkasan laporan yang Anda buat.
        </p>

    </div>


    <div class="dashboard-user">

        <div class="dashboard-user-avatar">
            {{ strtoupper(substr($user->name, 0, 1)) }}
        </div>

        <div>

           <strong>
                {{ $user->pegawai->nama ?? $user->name }}
            </strong>

            <span>
                NIP: {{ $user->pegawai->nip ?? $user->username }}
            </span>

        </div>

    </div>

</div>


<!-- =========================
     WELCOME
========================= -->

<div class="dashboard-welcome">

    <h2>
         Selamat Datang, {{ $user->pegawai->nama ?? $user->name }}
    </h2>

    <p>
        Sampaikan laporan terkait pelayanan maupun fasilitas
        rumah sakit melalui Layanan Pelaporan.
    </p>

</div>


<!-- =========================
     STATISTIK
========================= -->

<div class="dashboard-statistics">

    <!-- TOTAL -->
    <a href="{{ route('user.reports.index') }}" class="dashboard-stat-card dashboard-card-link">

        <div class="stat-icon stat-total">
            ▤
        </div>

        <div class="stat-content">

            <span>
                {{ $totalLaporan }}
            </span>

            <p>
                Total Laporan
            </p>

        </div>

    </a>


    <!-- MENUNGGU -->
    <a href="{{ route('user.reports.index', ['status' => 'menunggu']) }}" class="dashboard-stat-card dashboard-card-link">

        <div class="stat-icon stat-menunggu">
            ◷
        </div>

        <div class="stat-content">

            <span>
                {{ $menunggu }}
            </span>

            <p>
                Menunggu
            </p>

        </div>

    </a>


    <!-- DIPROSES -->
    <a href="{{ route('user.reports.index', ['status' => 'diproses']) }}" class="dashboard-stat-card dashboard-card-link">

        <div class="stat-icon stat-diproses">
            ↻
        </div>

        <div class="stat-content">

            <span>
                {{ $diproses }}
            </span>

            <p>
                Diproses
            </p>

        </div>

    </a>


    <!-- SELESAI -->
    <a href="{{ route('user.reports.index', ['status' => 'selesai']) }}" class="dashboard-stat-card dashboard-card-link">

        <div class="stat-icon stat-selesai">
            ✓
        </div>

        <div class="stat-content">

            <span>
                {{ $selesai }}
            </span>

            <p>
                Selesai
            </p>

        </div>

    </a>

    <a href="{{ route('user.reports.index', ['status' => 'dibatalkan']) }}" class="dashboard-stat-card dashboard-card-link">
        <div class="stat-icon stat-dibatalkan">×</div>
        <div class="stat-content">
            <span>{{ $dibatalkan }}</span>
            <p>Dibatalkan</p>
        </div>
    </a>

</div>

<section class="dashboard-incoming-section">
    <div class="dashboard-reports-header">
        <div>
            <h2>Laporan Masuk ke Ruangan Anda</h2>
            <p>
                @if ($user->ruangan)
                    Penempatan: {{ $user->ruangan->nama_ruangan }}. Laporan tujuan ruangan ini dapat Anda tindak lanjuti.
                @else
                    Penempatan ruangan belum ditetapkan admin. Statistik laporan masuk akan tampil setelah penempatan diatur.
                @endif
            </p>
        </div>
        @if ($user->ruangan_id)
            <a href="{{ route('user.handling.index') }}" class="dashboard-create-button">Buka Penanganan</a>
        @endif
    </div>

    <div class="dashboard-statistics">
        <a href="{{ route('user.handling.index') }}" class="dashboard-stat-card dashboard-card-link">
            <div class="stat-icon stat-total">▤</div>
            <div class="stat-content"><span>{{ $laporanMasukTotal }}</span><p>Total Laporan Masuk</p></div>
        </a>
        <a href="{{ route('user.handling.index', ['status' => 'menunggu']) }}" class="dashboard-stat-card dashboard-card-link">
            <div class="stat-icon stat-menunggu">◷</div>
            <div class="stat-content"><span>{{ $laporanMasukMenunggu }}</span><p>Menunggu Ditangani</p></div>
        </a>
        <a href="{{ route('user.handling.index', ['status' => 'diproses']) }}" class="dashboard-stat-card dashboard-card-link">
            <div class="stat-icon stat-diproses">↻</div>
            <div class="stat-content"><span>{{ $laporanMasukDiproses }}</span><p>Sedang Diproses</p></div>
        </a>
        <a href="{{ route('user.handling.index', ['status' => 'selesai']) }}" class="dashboard-stat-card dashboard-card-link">
            <div class="stat-icon stat-selesai">✓</div>
            <div class="stat-content"><span>{{ $laporanMasukSelesai }}</span><p>Selesai Ditangani</p></div>
        </a>
    </div>
</section>


<!-- =========================
     LAPORAN SAYA
========================= -->

<div class="dashboard-reports">

    <div class="dashboard-reports-header">

        <div>
        <h2>
            <a href="{{ route('user.reports.index') }}" class="dashboard-section-link">
                Riwayat Laporan Saya
            </a>
        </h2>

        <p>
            Daftar laporan yang Anda buat.
        </p>
    </div>


        <a
            href="{{ route('user.reports.create') }}"
            class="dashboard-create-button"
        >
            + Buat Laporan
        </a>

    </div>


    @if ($laporanTerbaru->count() > 0)

        <div class="dashboard-table-wrapper">

            <table class="dashboard-table">

                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            LAPORAN
                        </th>

                        <th>
                            JENIS
                        </th>

                        <th>
                            LOKASI
                        </th>


                        <th>
                            FOTO
                        </th>

                        <th>
                            STATUS
                        </th>

                        <th>
                            TANGGAL
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @foreach ($laporanTerbaru as $report)

                        <tr>

                            <!-- ID -->

                            <td class="report-id">
                                #{{ $report->id }}
                            </td>


                            <!-- LAPORAN -->

                            <td>

                                <div class="report-title">

                                    <strong>
                                        {{ $report->judul }}
                                    </strong>

                                    <span>
                                        {{ Str::limit($report->deskripsi, 45) }}
                                    </span>

                                </div>

                            </td>


                            <!-- JENIS -->

                            <td>

                                @if ($report->jenis_laporan === 'pelayanan')

                                    <span class="report-type type-pelayanan">
                                        Pelayanan
                                    </span>

                                @else

                                    <span class="report-type type-infrastruktur">
                                        Infrastruktur
                                    </span>

                                @endif

                            </td>


                            <!-- LOKASI -->

                            <td>

                                <div class="report-location"><span>{{ $report->ruangan }}</span></div>

                            </td>



                            <!-- FOTO -->

                            <td>
                                @if ($report->foto && file_exists(storage_path('app/public/' . $report->foto)))
                                    <img
                                        src="{{ asset('storage/' . $report->foto) }}"
                                        alt="Foto laporan"
                                        class="report-photo"
                                    >
                                @else
                                    <span class="no-photo">
                                        Tidak tersedia
                                    </span>
                                @endif
                            </td>

                            <!-- STATUS -->

                            <td>

                                @if ($report->status === 'menunggu')

                                    <span class="report-status status-menunggu">
                                        Menunggu
                                    </span>

                                @elseif ($report->status === 'diproses')

                                    <span class="report-status status-diproses">
                                        Diproses
                                    </span>

                                @elseif ($report->status === 'selesai')

                                    <span class="report-status status-selesai">
                                        Selesai
                                    </span>

                                @elseif ($report->status === 'dibatalkan')

                                    <span class="report-status status-dibatalkan">
                                        Dibatalkan
                                    </span>

                                @endif

                            </td>


                            <!-- TANGGAL -->

                            <td class="report-date">

                                {{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>


        @if ($totalLaporan > 5)

            <div class="dashboard-view-all">

                <a href="{{ route('user.reports.index') }}">
                    Lihat Semua Laporan →
                </a>

            </div>

        @endif


    @else

        <div class="dashboard-empty">

            <div class="dashboard-empty-icon">
                📋
            </div>

            <h3>
                Belum Ada Laporan
            </h3>

            <p>
                Anda belum membuat laporan.
            </p>

            <a
                href="{{ route('user.reports.create') }}"
                class="dashboard-create-button"
            >
                + Buat Laporan
            </a>

        </div>

    @endif

</div>

@endsection
