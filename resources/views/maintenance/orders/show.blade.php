@extends('layouts.app')
@section('title','Detail Order Perbaikan')
@section('content')
<div class="topbar">
    <h1>{{ $order->judul ?? 'Order #' . $order->id }} · {{ ucfirst($order->status) }}</h1>
    <p>{{ $order->barang?->nama_barang ?? $order->asset?->barang?->nama_barang ?? 'Barang tidak tersedia' }}</p>
</div>
<section class="account-management-card">
    <p><b>Pengajuan:</b> {{ $order->tanggal_pengajuan?->format('d/m/Y H:i') }} · {{ $order->pelapor?->name }}</p>
    <p><b>Tujuan pelaporan:</b> {{ $order->tujuan_pelaporan ?? '—' }}</p>
    <p><b>Barang:</b> {{ $order->barang?->nama_barang ?? 'Barang tidak tersedia' }}</p>
    <p><b>Ruangan pelapor:</b> {{ $order->details->first()?->ruanganPelapor?->nama_ruangan ?? $order->pelapor?->ruangan?->nama_ruangan ?? 'Belum ditentukan' }}</p>
    @if($order->details->first()?->asset)
        <p><b>Asset terkait:</b> ID #{{ $order->details->first()->asset->id }} · {{ $order->details->first()->asset->nomor_seri ?? 'Nomor seri tidak tercatat' }} · {{ $order->details->first()->asset->ruangan?->nama_ruangan ?? 'Lokasi tidak tercatat' }}</p>
    @endif
    <p><b>Kerusakan / keterangan:</b><br>{{ $order->deskripsi_kerusakan }}</p>
    @if($order->photos->isNotEmpty())
        <div class="form-group">
            <b>Foto bukti</b>
            @foreach($order->photos as $photo)
                <p><a href="{{ route('maintenance.orders.photos.show', ['orderId' => $order->id, 'photoId' => $photo->id]) }}" target="_blank" rel="noopener">{{ $photo->original_name ?? 'Lihat foto bukti' }}</a></p>
            @endforeach
        </div>
    @endif
    @if($canHandle && !in_array($order->status, ['selesai', 'ditolak'], true))
        <hr>
        <h2>Tindak Lanjut</h2>
        <form method="POST" action="{{ route('maintenance.repairs.update', $order->id) }}">
            @csrf
            @method('PUT')
            <div class="inventory-form-grid">
                <div class="form-group"><label>Status</label><select name="status" required><option value="diproses" @selected($order->status === 'diproses')>Diproses</option><option value="selesai">Selesai</option><option value="ditolak">Ditolak</option></select></div>
                @if($order->status === 'menunggu' && $candidateAssets->isNotEmpty())
                    <div class="form-group"><label>Unit asset yang dilaporkan</label><select name="asset_id" required><option value="">Pilih unit</option>@foreach($candidateAssets as $asset)<option value="{{ $asset->id }}" @selected($order->details->first()?->asset_id == $asset->id)>ID #{{ $asset->id }} · Seri {{ $asset->nomor_seri ?? 'tidak tercatat' }} · {{ ucfirst(str_replace('_',' ',$asset->kondisi)) }}</option>@endforeach</select><small class="muted-text">Pilih unit fisik yang rusak dari barang dan ruangan pelapor.</small></div>
                @elseif($order->status === 'menunggu' && $candidateAssets->isEmpty())
                    <div class="form-group inventory-form-wide"><small class="muted-text">Tidak ada unit asset aktif dengan barang dan ruangan yang sama. Order tetap dapat diterima, tetapi asset tidak akan ditautkan otomatis.</small></div>
                @endif
                <div class="form-group"><label>Tanggal perbaikan</label><input type="datetime-local" name="tanggal_perbaikan" value="{{ now()->format('Y-m-d\\TH:i') }}"></div>
                <div class="form-group inventory-form-wide"><label>Tindakan perbaikan (wajib saat selesai)</label><textarea name="tindakan_perbaikan" rows="3"></textarea></div>
                <div class="form-group"><label>Biaya (Rp)</label><input type="number" min="0" step="0.01" name="biaya"></div>
                <div class="form-group inventory-form-wide"><label>Hasil</label><textarea name="hasil_perbaikan" rows="2"></textarea></div>
                <div class="form-group inventory-form-wide"><label>Keterangan / alasan penolakan</label><textarea name="keterangan" rows="2"></textarea></div>
            </div>
            <button class="btn-submit">Simpan Tindak Lanjut</button>
        </form>
    @endif
</section>
<section class="account-management-card">
    <h2>Riwayat Status</h2>
    @forelse($order->histories as $history)
        <p>{{ $history->created_at?->format('d/m/Y H:i') }} · <b>{{ ucfirst($history->status) }}</b> · {{ $history->changedBy?->name }} · {{ $history->keterangan }}</p>
    @empty
        <p>Belum ada riwayat status.</p>
    @endforelse
    <h2>Riwayat Perbaikan</h2>
    @forelse($order->repairs as $repair)
        @forelse($repair->details as $detail)
            <p>{{ $detail->tanggal_perbaikan?->format('d/m/Y') }} · {{ $detail->tindakan_perbaikan }} · Biaya Rp {{ number_format((float) ($detail->biaya ?? 0), 0, ',', '.') }} · {{ $detail->hasil_perbaikan }}</p>
        @empty
            <p>Belum ada tindakan perbaikan.</p>
        @endforelse
    @empty
        <p>Belum ada tindakan perbaikan.</p>
    @endforelse
</section>
@endsection
