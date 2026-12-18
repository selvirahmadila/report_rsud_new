@extends('layouts.app')

@section('title', 'Riwayat Penanganan - Layanan Pelaporan')

@section('content')
<div class="dashboard-topbar"><div><h1>Riwayat Penanganan</h1><p>Kasus yang pernah Anda ambil, beserta catatan status dan aktivitasnya.</p></div></div>

<section class="report-card handling-page-card">
    @forelse ($reports as $report)
        <article class="handling-history-card">
            <div class="handling-history-heading">
                <div><h2><a href="{{ route('user.handling.show', $report->id) }}">#{{ $report->id }} · {{ $report->judul }}</a></h2><p>{{ $report->room?->nama_ruangan ?? $report->ruangan }} @if ($report->barang) · {{ $report->barang->nama_barang }}@endif</p></div>
                <span class="report-status status-{{ $report->status }}">{{ ucfirst($report->status) }}</span>
            </div>
            <p><strong>Pelapor:</strong> {{ $report->user?->name ?? '-' }} · <strong>Dibuat:</strong> {{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</p>
            @include('partials.report-status-history', ['report' => $report])
        </article>
    @empty
        <div class="dashboard-empty"><div class="dashboard-empty-icon">📋</div><h3>Belum Ada Riwayat Penanganan</h3><p>Laporan yang Anda ambil dari antrean ruangan akan tampil di sini.</p><a class="dashboard-create-button" href="{{ route('user.handling.index') }}">Buka Antrean Laporan</a></div>
    @endforelse
    @include('partials.pagination', ['paginator' => $reports])
</section>
@endsection
