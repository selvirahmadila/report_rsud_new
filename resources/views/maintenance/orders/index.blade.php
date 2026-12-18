@extends('layouts.app')
@section('title', $canHandle ? 'Perbaikan Alat' : 'Order Perbaikan Alat')
@section('content')
<div class="topbar topbar-actions">
    <div>
        <h1>{{ $canHandle ? 'Perbaikan Alat' : 'Order Perbaikan Alat' }}</h1>
        <p>{{ $canHandle ? 'Daftar order masuk untuk ditindaklanjuti.' : 'Buat order perbaikan dan pantau riwayat pengajuan Anda.' }}</p>
    </div>
    @unless($canHandle)
        <a class="btn-submit" href="{{ route('maintenance.orders.create') }}">+ Buat Order Perbaikan</a>
    @endunless
</div>
<section class="account-management-card">
    <h2>{{ $canHandle ? 'Daftar Order Masuk' : 'Riwayat Order Perbaikan' }}</h2>
    <div class="table-wrapper">
        <table class="account-table">
            <thead><tr><th>Tanggal</th><th>Judul</th><th>Nama Barang</th><th>Tujuan</th><th>{{ $canHandle ? 'Pelapor' : 'Status' }}</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($orders as $order)
                <tr>
                    <td>{{ $order->tanggal_pengajuan?->format('d/m/Y H:i') }}</td>
                    <td>{{ $order->judul ?? 'Order #' . $order->id }}</td>
                    <td>{{ $order->barang?->nama_barang ?? $order->asset?->barang?->nama_barang ?? 'Barang tidak tersedia' }}</td>
                    <td>{{ $order->tujuan_pelaporan ?? '—' }}</td>
                    <td>{{ $canHandle ? $order->pelapor?->name : ucfirst($order->status) }}</td>
                    <td><a href="{{ route($canHandle ? 'maintenance.repairs.show' : 'maintenance.orders.show', $order->id) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada riwayat order perbaikan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $orders])
</section>
@endsection
