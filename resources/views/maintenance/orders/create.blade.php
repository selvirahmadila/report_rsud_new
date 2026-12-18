@extends('layouts.app')
@section('title','Buat Order Perbaikan Alat')
@section('content')
<div class="topbar"><h1>Buat Order Perbaikan Alat</h1><p>Laporkan barang yang perlu diperbaiki. Order akan diteruskan ke IPSRS atau IT.</p></div>
<section class="account-management-card">
    <form method="POST" action="{{ route('maintenance.orders.store') }}" enctype="multipart/form-data" id="maintenance-order-form">
        @csrf
        <div class="inventory-form-grid">
            <div class="form-group inventory-form-wide">
                <label for="judul">Judul laporan</label>
                <input id="judul" type="text" name="judul" maxlength="150" value="{{ old('judul') }}" placeholder="Contoh: Komputer di ruang pendaftaran bermasalah" required>
                @error('judul')<small class="error-text">{{ $message }}</small>@enderror
            </div>
            <div class="form-group inventory-form-wide">
                <label for="barang_id">Barang yang dilaporkan</label>
                <select id="barang_id" name="barang_id" required>
                    <option value="">-- Cari berdasarkan nama barang --</option>
                    @foreach($barang as $item)
                        <option value="{{ $item->id }}" @selected((string) old('barang_id', $selectedBarangId) === (string) $item->id)>{{ $item->nama_barang }}</option>
                    @endforeach
                </select>
                @error('barang_id')<small class="error-text">{{ $message }}</small>@enderror
                <small>Daftar barang hanya untuk dipilih saat membuat order. Pengguna tidak dapat mengubah data barang.</small>
            </div>
            <div class="form-group">
                <label for="tujuan_pelaporan">Tujuan pelaporan</label>
                <select id="tujuan_pelaporan" name="tujuan_pelaporan" required>
                    <option value="">Pilih tujuan</option>
                    @foreach($tujuanPelaporan as $tujuan)
                        <option value="{{ $tujuan }}" @selected(old('tujuan_pelaporan') === $tujuan)>{{ $tujuan }}</option>
                    @endforeach
                </select>
                @error('tujuan_pelaporan')<small class="error-text">{{ $message }}</small>@enderror
            </div>
            <div class="form-group">
                <label for="tanggal_pengajuan">Tanggal pengajuan</label>
                <input id="tanggal_pengajuan" type="datetime-local" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan') }}" required>
                @error('tanggal_pengajuan')<small class="error-text">{{ $message }}</small>@enderror
            </div>
            <div class="form-group inventory-form-wide">
                <label for="deskripsi_kerusakan">Keterangan kerusakan</label>
                <textarea id="deskripsi_kerusakan" name="deskripsi_kerusakan" rows="5" maxlength="5000" placeholder="Jelaskan kondisi atau kendala barang" required>{{ old('deskripsi_kerusakan') }}</textarea>
                @error('deskripsi_kerusakan')<small class="error-text">{{ $message }}</small>@enderror
            </div>
            <div class="form-group inventory-form-wide">
                <label for="foto">Foto bukti <span>(opsional)</span></label>
                <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                <small>Format JPG, PNG, atau WebP. Ukuran maksimal 5 MB.</small>
                @error('foto')<small class="error-text">{{ $message }}</small>@enderror
            </div>
        </div>
        <div class="form-actions">
            <a href="{{ route('maintenance.orders.index') }}" class="btn-cancel">Batal</a>
            <button class="btn-submit" type="submit">Kirim Order</button>
        </div>
    </form>
</section>
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const barangSelect = document.getElementById('barang_id');
    if (barangSelect && window.TomSelect) {
        new TomSelect(barangSelect, {
            create: false,
            allowEmptyOption: true,
            placeholder: '-- Ketik nama barang --',
            searchField: ['text'],
            maxOptions: 1000,
            sortField: { field: 'text', direction: 'asc' }
        });
    }

    const dateInput = document.getElementById('tanggal_pengajuan');
    if (dateInput && !dateInput.value) {
        const deviceDate = new Date();
        dateInput.value = new Date(deviceDate.getTime() - deviceDate.getTimezoneOffset() * 60000)
            .toISOString()
            .slice(0, 16);
    }
});
</script>
@endpush
@endsection
