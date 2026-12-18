@extends('layouts.app')

@section('title', 'Riwayat Laporan - Layanan Pelaporan')

@section('content')

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif

<!-- TOPBAR -->
<div class="dashboard-topbar">

    <div>
        <h1>
                Riwayat Laporan
        </h1>

        <p>
                Daftar laporan yang Anda kirim beserta riwayat status dan aktivitas penanganannya.
        </p>
    </div>

    <div class="dashboard-user">

        <div class="dashboard-user-avatar">
            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
        </div>

        <div>
            <strong>
                {{ Auth::user()->name }}
            </strong>

            <span>
                Petugas
            </span>
        </div>

    </div>

</div>


<!-- DAFTAR LAPORAN -->
<div class="dashboard-reports">

    <!-- HEADER -->
    <div class="dashboard-reports-header">

        <div>

            <h2>
                Daftar Laporan
            </h2>

            <p>
                Pantau status laporan yang telah Anda sampaikan.
            </p>

        </div>

        <a
            href="{{ route('user.reports.create') }}"
            class="dashboard-create-button"
        >
            + Buat Laporan
        </a>

    </div>

    <form method="GET" action="{{ route('user.reports.index') }}" class="account-filter user-report-filter">
        <select name="status" aria-label="Filter status laporan">
            <option value="">Semua status</option>
            <option value="menunggu" @selected($status === 'menunggu')>Menunggu</option>
            <option value="diproses" @selected($status === 'diproses')>Diproses</option>
            <option value="selesai" @selected($status === 'selesai')>Selesai</option>
            <option value="dibatalkan" @selected($status === 'dibatalkan')>Dibatalkan</option>
        </select>
        <button type="submit" class="btn-search">Filter</button>
        @if ($status !== '')
            <a href="{{ route('user.reports.index') }}" class="btn-reset">Reset</a>
        @endif
    </form>


    <!-- JIKA ADA LAPORAN -->
    @if ($reports->count() > 0)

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
                            PENEMPATAN PELAPOR
                        </th>

                        <th>LOKASI TUJUAN</th>

                        <th>BARANG</th>
                        <th>KONDISI BARANG</th>
                        <th>PENANGGUNG JAWAB</th>


                        <th>
                            FOTO
                        </th>

                        <th>
                            STATUS
                        </th>

                        <th>
                            TANGGAL
                        </th>

                        <th>
                            AKSI
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @foreach ($reports as $report)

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
                                        {{ Str::limit($report->deskripsi, 50) }}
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


                            <!-- PENEMPATAN PELAPOR -->
                            <td>

                                <div class="report-location"><span>{{ $placementRoom?->nama_ruangan ?? 'Belum ditetapkan' }}</span></div>

                            </td>

                            <!-- LOKASI TUJUAN LAPORAN -->
                            <td>

                                <div class="report-location"><span>{{ $report->room?->nama_ruangan ?? $report->ruangan }}</span></div>

                            </td>

                            <td>{{ $report->barang?->nama_barang ?? '-' }}</td>
                            <td>{{ $report->barang ? ['baik' => 'Baik', 'rusak' => 'Rusak', 'dalam_perbaikan' => 'Dalam Perbaikan', 'tidak_aktif' => 'Tidak Aktif'][$report->barang->kondisi] : '-' }}</td>
                            <td>{{ $report->handler?->pegawai?->nama ?? $report->handler?->name ?? 'Belum ditangani' }}</td>



                            <!-- FOTO -->
                            <td>

                                @if (
                                    $report->foto &&
                                    file_exists(storage_path('app/public/' . $report->foto))
                                )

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


                            <!-- AKSI -->
                            <td>

                                <div class="report-actions">

                                    <a
                                        href="{{ route('user.reports.show', $report->id) }}"
                                        class="btn-detail"
                                    >
                                        Detail
                                    </a>


                                    @if ($report->status === 'menunggu')

                                        <a
                                            href="{{ route('user.reports.edit', $report->id) }}"
                                            class="btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form action="{{ route('user.reports.cancel', $report->id) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan laporan ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-cancel-report">Batalkan</button>
                                        </form>

                                    @else

                                        <button type="button" class="btn-edit" disabled aria-disabled="true" title="Laporan yang sudah diproses tidak dapat diedit">Edit</button>
                                        <button type="button" class="btn-cancel-report" disabled aria-disabled="true" title="Laporan yang sudah diproses tidak dapat dibatalkan">Batalkan</button>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @else

        <!-- EMPTY -->
        <div class="dashboard-empty">

            <div class="dashboard-empty-icon">
                📋
            </div>

            <h3>
                {{ $status !== '' ? 'Tidak Ada Laporan pada Status Ini' : 'Belum Ada Laporan' }}
            </h3>

            <p>
                {{ $status !== '' ? 'Coba pilih status lain atau tampilkan semua laporan.' : 'Anda belum membuat laporan.' }}
            </p>

            @if ($status !== '')
                <a href="{{ route('user.reports.index') }}" class="btn-secondary">Tampilkan Semua</a>
            @else
                <a href="{{ route('user.reports.create') }}" class="dashboard-create-button">+ Buat Laporan</a>
            @endif

        </div>

    @endif

</div>

@endsection
