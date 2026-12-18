@extends('layouts.app')

@section('title', 'Detail Laporan - Layanan Pelaporan')

@section('content')
<div class="topbar topbar-actions">
    <div><h1>Detail Laporan #{{ $report->id }}</h1><p>Dibuat pada {{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }} WIB</p></div>
</div>

<section class="account-management-card report-detail-card">
    <dl class="detail-list">
        <dt>Pelapor</dt><dd>{{ $report->user?->name ?? 'Akun tidak ditemukan' }} ({{ $report->user?->username ?? '-' }})</dd>
        <dt>Jenis laporan</dt><dd>{{ ucfirst($report->jenis_laporan) }}</dd>
        <dt>Judul</dt><dd>{{ $report->judul }}</dd>
        <dt>Ruangan</dt><dd>{{ $report->room?->nama_ruangan ?? $report->ruangan }}</dd>
        @if ($report->barang)
            <dt>Barang terkait</dt><dd><a href="{{ route('admin.inventory.show', $report->barang->id) }}">{{ $report->barang->nama_barang }}</a></dd>
        @endif
        <dt>Deskripsi</dt><dd>{{ $report->deskripsi }}</dd>
        <dt>Status saat ini</dt><dd>{{ ucfirst($report->status) }}</dd>
        @if ($report->foto)
            <dt>Foto bukti</dt>
            <dd><a href="{{ asset('storage/' . $report->foto) }}" target="_blank" rel="noopener">Buka foto bukti</a></dd>
        @endif
    </dl>

    @include('partials.report-status-history', ['report' => $report])

    <p class="report-history-empty">Halaman ini hanya untuk melihat laporan dan seluruh riwayatnya.</p>
</section>
@endsection
