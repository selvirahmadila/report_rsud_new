@extends('layouts.app')

@section('title', 'Riwayat Perbaikan - Layanan Pelaporan')

@section('content')
<div class="topbar"><h1>Riwayat Kerusakan &amp; Perbaikan</h1><p>Lihat catatan perbaikan, penanggung jawab, biaya, dan sumber dana dari laporan serta data riwayat yang tersedia.</p></div>

<section class="account-management-card maintenance-summary">
    <div><span>Total Catatan</span><strong>{{ $totalCatatan }}</strong></div>
    <div><span>Total Biaya pada Filter Ini</span><strong>Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }}</strong></div>
</section>

<section class="account-management-card">
    <form method="GET" action="{{ route('admin.inventory.maintenance') }}" class="account-filter report-filter">
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama barang atau judul laporan">
        <select name="status"><option value="">Semua status</option>@foreach (['dilaporkan' => 'Dilaporkan', 'dalam_perbaikan' => 'Dalam Perbaikan', 'selesai' => 'Selesai', 'tidak_dapat_diperbaiki' => 'Tidak Dapat Diperbaiki'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
        <button type="submit" class="btn-search">Filter</button>
    </form>

    <h2>Catatan Perbaikan</h2>
    <div class="table-wrapper"><table class="account-table maintenance-table">
        <thead><tr><th>Barang</th><th>Kerusakan / Laporan</th><th>Status</th><th>Penanggung Jawab</th><th>Biaya &amp; Dana</th></tr></thead>
        <tbody>
        @forelse ($records as $record)
            <tr>
                <td><a href="{{ route('admin.inventory.show', $record->barang_id) }}"><strong>{{ $record->barang?->nama_barang ?? 'Barang dihapus' }}</strong></a></td>
                <td>{{ Str::limit($record->deskripsi_kerusakan, 160) }}<br><small>Dilaporkan {{ $record->tanggal_lapor?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} @if ($record->report) · <a href="{{ route('admin.reports.show', $record->report_id) }}">Laporan #{{ $record->report_id }}</a>@endif</small></td>
                <td>{{ ['dilaporkan' => 'Dilaporkan', 'dalam_perbaikan' => 'Dalam Perbaikan', 'selesai' => 'Selesai', 'tidak_dapat_diperbaiki' => 'Tidak Dapat Diperbaiki'][$record->status] ?? ucfirst($record->status) }}@if ($record->tanggal_perbaikan)<br><small>Diperbaiki {{ $record->tanggal_perbaikan->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</small>@endif</td>
                <td>{{ $record->penanggungJawab?->pegawai?->nama ?? $record->penanggungJawab?->name ?? 'Belum ditetapkan' }}</td>
                <td>Rp {{ number_format((float) $record->biaya_perbaikan, 0, ',', '.') }}<br><small>{{ $record->sumber_dana ?: 'Sumber dana belum dicatat' }}</small></td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada catatan perbaikan tersimpan.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @include('partials.pagination', ['paginator' => $records])
</section>

<section class="account-management-card">
    <div class="account-management-header"><div><h2>Riwayat tindak lanjut laporan</h2><p>Laporan yang belum memiliki catatan perbaikan tersendiri ditampilkan dari riwayat laporan dan aktivitas penanganannya.</p></div></div>
    <div class="table-wrapper"><table class="account-table maintenance-table">
        <thead><tr><th>Barang</th><th>Laporan / Deskripsi</th><th>Status &amp; Kondisi</th><th>Penanggung Jawab</th><th>Biaya &amp; Dana</th></tr></thead>
        <tbody>
        @forelse ($reportRecords as $report)
            @php
                $latestFinancialAction = $report->actions
                    ->filter(fn ($action) => $action->biaya_perbaikan !== null || filled($action->sumber_dana))
                    ->last();
            @endphp
            <tr>
                <td>
                    @if ($report->barang)
                        <a href="{{ route('admin.inventory.show', $report->barang_id) }}"><strong>{{ $report->barang->nama_barang }}</strong></a>
                    @else
                        <strong>Barang tidak dikaitkan</strong>
                    @endif
                </td>
                <td><a href="{{ route('admin.reports.show', $report->id) }}">Laporan #{{ $report->id }} · {{ $report->judul }}</a><br><small>{{ Str::limit($report->deskripsi, 140) }} · {{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</small></td>
                <td>{{ ['menunggu' => 'Dilaporkan', 'diproses' => 'Dalam Perbaikan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'][$report->status] ?? ucfirst($report->status) }}<br><small>Kondisi barang saat ini: {{ ['baik' => 'Baik', 'rusak' => 'Rusak', 'dalam_perbaikan' => 'Dalam Perbaikan', 'tidak_aktif' => 'Tidak Aktif'][$report->barang?->kondisi] ?? 'Belum tercatat' }}</small></td>
                <td>{{ $report->handler?->pegawai?->nama ?? $report->handler?->name ?? 'Belum ditangani' }}</td>
                <td>{{ $latestFinancialAction?->biaya_perbaikan !== null ? 'Rp ' . number_format((float) $latestFinancialAction->biaya_perbaikan, 0, ',', '.') : 'Belum dicatat' }}<br><small>{{ $latestFinancialAction?->sumber_dana ?: 'Sumber dana belum dicatat' }}</small></td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada laporan tanpa catatan perbaikan tersendiri.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
@endsection
