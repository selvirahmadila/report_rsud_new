@extends('layouts.app')

@section('title', $barang->nama_barang . ' - Inventaris Layanan Pelaporan')

@section('content')
<div class="topbar topbar-actions"><div><h1>{{ $barang->nama_barang }}</h1><p>{{ $barang->kategori?->nama_kategori ?? 'Tanpa kategori' }} / {{ $barang->subkategori?->nama_subkategori ?? 'Tanpa subkategori' }}</p></div><a class="btn-submit" href="{{ route('admin.inventory.edit', $barang->id) }}">Edit Barang</a></div>

<section class="account-management-card inventory-detail-grid">
    <div><span class="detail-label">Merek / Model</span><strong>{{ trim(($barang->merek ?? '') . ' ' . ($barang->model ?? '')) ?: '-' }}</strong></div>
    <div><span class="detail-label">Nomor Seri</span><strong>{{ $barang->nomor_seri ?: '-' }}</strong></div>
    <div><span class="detail-label">Tanggal Perolehan</span><strong>{{ $barang->tanggal_perolehan?->format('d/m/Y') ?? '-' }}</strong></div>
    <div><span class="detail-label">Harga Perolehan</span><strong>{{ $barang->harga_perolehan !== null ? 'Rp ' . number_format((float) $barang->harga_perolehan, 0, ',', '.') : '-' }}</strong></div>
    <div><span class="detail-label">Sumber Dana</span><strong>{{ $barang->sumber_dana ?: '-' }}</strong></div>
    <div class="inventory-detail-wide"><span class="detail-label">Spesifikasi / Catatan</span><p>{{ $barang->spesifikasi ?: $barang->catatan ?: '-' }}</p></div>
</section>

<section class="account-management-card">
    <h2>Histori Laporan Kerusakan</h2>
    <div class="table-wrapper"><table class="account-table"><thead><tr><th>ID</th><th>Judul</th><th>Pelapor</th><th>Penanggung Jawab Kasus</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
    @forelse ($barang->reports as $report)
        <tr><td>#{{ $report->id }}</td><td>{{ $report->judul }}</td><td>{{ $report->user?->name ?? '-' }}</td><td>{{ $report->handler?->pegawai?->nama ?? $report->handler?->name ?? 'Belum diambil' }}</td><td>{{ ucfirst($report->status) }}</td><td>{{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td><td><a href="{{ route('admin.reports.show', $report->id) }}">Detail Laporan</a></td></tr>
    @empty
        <tr><td colspan="7">Belum ada laporan yang dikaitkan dengan barang ini.</td></tr>
    @endforelse
    </tbody></table></div>
</section>

<section class="account-management-card">
    <h2>Histori Perbaikan</h2>
    <div class="table-wrapper"><table class="account-table"><thead><tr><th>Tanggal Lapor</th><th>Kerusakan</th><th>Status</th><th>Penanggung Jawab</th><th>Biaya</th><th>Sumber Dana</th><th>Laporan</th></tr></thead><tbody>
    @forelse ($barang->historiPerbaikan as $history)
        <tr><td>{{ $history->tanggal_lapor?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td><td>{{ Str::limit($history->deskripsi_kerusakan, 100) }}</td><td>{{ ['dilaporkan' => 'Dilaporkan', 'dalam_perbaikan' => 'Dalam Perbaikan', 'selesai' => 'Selesai', 'tidak_dapat_diperbaiki' => 'Tidak Dapat Diperbaiki'][$history->status] }}</td><td>{{ $history->penanggungJawab?->pegawai?->nama ?? $history->penanggungJawab?->name ?? '-' }}</td><td>Rp {{ number_format((float) $history->biaya_perbaikan, 0, ',', '.') }}</td><td>{{ $history->sumber_dana ?: '-' }}</td><td>{{ $history->report ? '#' . $history->report->id : '-' }}</td></tr>
    @empty
        <tr><td colspan="7">Belum ada histori perbaikan.</td></tr>
    @endforelse
    </tbody></table></div>
</section>
@endsection
