@extends('layouts.app')
@section('title','Edit Asset')
@section('content')
<div class="topbar"><h1>Edit Asset #{{ $asset->id }}</h1><p>Perbarui data unit fisik, nomor seri, atau penempatannya.</p></div>
<section class="account-management-card"><form method="POST" action="{{ route('assets.update',$asset->id) }}">@csrf @method('PUT')<div class="inventory-form-grid">
<div class="form-group"><label>Master Barang</label><select name="barang_id" required>@foreach($barang as $item)<option value="{{ $item->id }}" @selected(old('barang_id',$asset->barang_id)==$item->id)>{{ $item->nama_barang }}</option>@endforeach</select></div>
<div class="form-group"><label>Merek</label><input name="merek" value="{{ old('merek',$asset->merek) }}"></div><div class="form-group"><label>Model</label><input name="model" value="{{ old('model',$asset->model) }}"></div><div class="form-group"><label>Nomor seri</label><input name="nomor_seri" value="{{ old('nomor_seri',$asset->nomor_seri) }}"></div>
<div class="form-group"><label>Tanggal perolehan</label><input type="date" name="tanggal_perolehan" value="{{ old('tanggal_perolehan',$asset->tanggal_perolehan?->format('Y-m-d')) }}"></div><div class="form-group"><label>Harga</label><input type="number" step="0.01" min="0" name="harga_perolehan" value="{{ old('harga_perolehan',$asset->harga_perolehan) }}"></div>
<div class="form-group"><label>Ruangan</label><select name="ruangan_id"><option value="">—</option>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected(old('ruangan_id',$asset->ruangan_id)==$room->id)>{{ $room->nama_ruangan }}</option>@endforeach</select></div><div class="form-group"><label>Kondisi</label><select name="kondisi">@foreach(['baik'=>'Baik','rusak'=>'Rusak','perlu_perbaikan'=>'Perlu perbaikan'] as $key=>$label)<option value="{{ $key }}" @selected(old('kondisi',$asset->kondisi)==$key)>{{ $label }}</option>@endforeach</select></div>
<div class="form-group inventory-form-wide"><label>Catatan</label><textarea name="catatan">{{ old('catatan',$asset->catatan) }}</textarea></div></div><div class="form-actions"><button class="btn-submit">Simpan</button></div></form></section>
@endsection
