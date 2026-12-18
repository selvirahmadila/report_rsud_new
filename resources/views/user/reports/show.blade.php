@extends('layouts.app')

@section('title', 'Detail Laporan #' . $report->id)

@section('content')
<div class="dashboard-topbar">
    <div>
        <h1>Detail Laporan #{{ $report->id }}</h1>
        <p>Dibuat pada {{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }} WIB</p>
    </div>
</div>

<section class="report-card">
    <h2>{{ $report->judul }}</h2>
    <p><strong>Jenis:</strong> {{ ucfirst($report->jenis_laporan) }}</p>
    <p><strong>Penempatan pelapor:</strong> {{ $report->user?->ruangan?->nama_ruangan ?? 'Belum ditetapkan' }}</p>
    <p><strong>Lokasi tujuan laporan:</strong> {{ $report->room?->nama_ruangan ?? $report->ruangan }}</p>
    @if ($report->barang)
        <p><strong>Barang terkait:</strong> {{ $report->barang->nama_barang }}</p>
    @endif
    <p><strong>Status:</strong> {{ ucfirst($report->status) }}</p>
    @include('partials.report-status-history', ['report' => $report])
    <h3>Deskripsi</h3>
    <p>{{ $report->deskripsi }}</p>
    @if ($report->foto)
        <h3>Foto bukti</h3>
        <a href="{{ asset('storage/' . $report->foto) }}" target="_blank" rel="noopener">
            <img src="{{ asset('storage/' . $report->foto) }}" alt="Foto bukti laporan" class="report-photo-preview">
        </a>
    @endif
    @if ($report->status === 'menunggu')
        <a href="{{ route('user.reports.edit', $report->id) }}" class="btn-edit">Edit laporan</a>
        <form action="{{ route('user.reports.cancel', $report->id) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan laporan ini?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn-cancel-report">Batalkan laporan</button>
        </form>
    @else
        <button type="button" class="btn-edit" disabled aria-disabled="true">Edit laporan</button>
        <button type="button" class="btn-cancel-report" disabled aria-disabled="true">Batalkan laporan</button>
    @endif
</section>
@endsection
