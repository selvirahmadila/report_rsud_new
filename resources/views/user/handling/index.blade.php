@extends('layouts.app')

@section('title', 'Penanganan Laporan - Layanan Pelaporan')

@section('content')
<div class="dashboard-topbar"><div><h1>Penanganan Laporan</h1><p>Laporan yang dikirim ke ruangan penempatan Anda.</p></div></div>
<section class="report-card handling-page-card">
    <form method="GET" action="{{ route('user.handling.index') }}" class="handling-filter">
        <label for="status">Filter status</label>
        <select id="status" name="status">
            <option value="">Semua status</option>
            <option value="menunggu" @selected($statusFilter === 'menunggu')>Menunggu</option>
            <option value="diproses" @selected($statusFilter === 'diproses')>Diproses</option>
            <option value="selesai" @selected($statusFilter === 'selesai')>Selesai</option>
        </select>
        <button type="submit" class="btn-submit">Terapkan</button>
    </form>
    <div class="table-wrapper"><table class="account-table handling-report-table">
        <thead><tr><th>ID</th><th>Judul</th><th>Barang</th><th>Ruangan</th><th>Pelapor</th><th>Status</th><th>Penanggung Jawab</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($reports as $report)
            <tr>
                <td>#{{ $report->id }}</td><td>{{ $report->judul }}</td>
                <td>{{ $report->barang?->nama_barang ?? '-' }}</td>
                <td>{{ $report->room?->nama_ruangan ?? $report->ruangan }}</td>
                <td>{{ $report->user?->name ?? '-' }}</td><td>{{ ucfirst($report->status) }}</td>
                <td>{{ $report->handler?->pegawai?->nama ?? $report->handler?->name ?? 'Belum diambil' }}</td>
                <td><a href="{{ route('user.handling.show', $report->id) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada laporan untuk ruangan Anda dengan status tersebut.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @include('partials.pagination', ['paginator' => $reports])
</section>
@endsection
