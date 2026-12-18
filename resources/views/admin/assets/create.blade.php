@extends('layouts.app')
@section('title','Tambah Unit Asset')
@section('content')
<div class="topbar"><h1>Tambah Unit Asset</h1><p>Setiap unit disimpan sebagai catatan terpisah dengan ID otomatis.</p></div>
<section class="account-management-card"><form method="POST" action="{{ route('assets.store') }}">@csrf<div class="inventory-form-grid">
<div class="form-group"><label>Master Barang</label><select name="barang_id" required><option value="">Pilih barang</option>@foreach($barang as $item)<option value="{{ $item->id }}" @selected(old('barang_id')==$item->id)>{{ $item->nama_barang }}</option>@endforeach</select></div>
<div class="form-group"><label>Jumlah unit</label><input type="number" name="jumlah" min="1" max="500" required value="{{ old('jumlah',1) }}"></div>
<div class="form-group"><label>Merek</label><input name="merek" maxlength="100"></div><div class="form-group"><label>Model</label><input name="model" maxlength="100"></div>
<div class="form-group"><label>Nomor seri (opsional)</label><input name="nomor_seri" maxlength="150" placeholder="Jika jumlah lebih dari satu, diberi akhiran urutan"></div><div class="form-group"><label>Tanggal perolehan</label><input type="date" name="tanggal_perolehan" value="{{ old('tanggal_perolehan') }}"></div>
<div class="form-group"><label>Harga per unit (Rp)</label><input type="number" name="harga_perolehan" min="0" step="0.01"></div><div class="form-group"><label>Ruangan</label><select name="ruangan_id"><option value="">Belum ditempatkan</option>@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->nama_ruangan }}</option>@endforeach</select></div>
<div class="form-group"><label>Kondisi awal</label><select name="kondisi"><option value="baik">Baik</option><option value="rusak">Rusak</option><option value="perlu_perbaikan">Perlu perbaikan</option></select></div><div class="form-group inventory-form-wide"><label>Catatan</label><textarea name="catatan" rows="3"></textarea></div></div><div class="form-actions"><a class="btn-cancel" href="{{ route('assets.index') }}">Batal</a><button class="btn-submit">Buat Asset</button></div></form></section>
@endsection
