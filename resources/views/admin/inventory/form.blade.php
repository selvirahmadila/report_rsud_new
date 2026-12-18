@extends('layouts.app')

@section('title', ($barang ? 'Edit Barang' : 'Tambah Barang') . ' - Layanan Pelaporan')

@section('content')
<div class="topbar"><h1>{{ $barang ? 'Edit Barang' : 'Tambah Barang' }}</h1><p>Lengkapi identitas dan kategori barang.</p></div>
<section class="account-management-card inventory-form-card">
    @if ($categories->isEmpty())
        <div class="alert alert-error">Buat kategori terlebih dahulu sebelum menambahkan barang. <a href="{{ route('admin.inventory.categories') }}">Kelola kategori barang</a>.</div>
    @endif
    <form action="{{ $barang ? route('admin.inventory.update', $barang->id) : route('admin.inventory.store') }}" method="POST">
        @csrf
        @if ($barang) @method('PUT') @endif
        <div class="inventory-form-grid">
            <div class="form-group"><label for="nama_barang">Nama Barang</label><input id="nama_barang" name="nama_barang" value="{{ old('nama_barang', $barang?->nama_barang) }}" maxlength="150" required>@error('nama_barang')<small class="error-text">{{ $message }}</small>@enderror</div>
            <div class="form-group"><label for="kategori_id">Kategori</label><select id="kategori_id" name="kategori_id" required><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('kategori_id', $barang?->barang_kategori_id) == $category->id)>{{ $category->nama_kategori }}</option>@endforeach</select>@error('kategori_id')<small class="error-text">{{ $message }}</small>@enderror</div>
            <div class="form-group"><label for="subkategori_id">Subkategori</label><select id="subkategori_id" name="subkategori_id" required><option value="">Pilih subkategori</option>@foreach ($categories as $category)@foreach ($category->subkategori as $subcategory)<option value="{{ $subcategory->id }}" data-kategori="{{ $category->id }}" @selected(old('subkategori_id', $barang?->barang_kategori_detail_id) == $subcategory->id)>{{ $subcategory->nama_subkategori }}</option>@endforeach @endforeach</select>@error('subkategori_id')<small class="error-text">{{ $message }}</small>@enderror</div>
            <div class="form-group"><label for="merek">Merek</label><input id="merek" name="merek" value="{{ old('merek', $barang?->merek) }}" maxlength="100"></div>
            <div class="form-group"><label for="model">Model</label><input id="model" name="model" value="{{ old('model', $barang?->model) }}" maxlength="100"></div>
            <div class="form-group"><label for="nomor_seri">Nomor Seri</label><input id="nomor_seri" name="nomor_seri" value="{{ old('nomor_seri', $barang?->nomor_seri) }}" maxlength="150"></div>
            <div class="form-group"><label for="tanggal_perolehan">Tanggal Perolehan</label><input type="date" id="tanggal_perolehan" name="tanggal_perolehan" value="{{ old('tanggal_perolehan', $barang?->tanggal_perolehan?->format('Y-m-d')) }}"></div>
            <div class="form-group"><label for="harga_perolehan">Harga Perolehan (Rp)</label><input type="number" id="harga_perolehan" name="harga_perolehan" min="0" step="0.01" value="{{ old('harga_perolehan', $barang?->harga_perolehan) }}"></div>
            <div class="form-group"><label for="sumber_dana">Sumber Dana</label><input id="sumber_dana" name="sumber_dana" maxlength="150" placeholder="Contoh: APBD, BLUD, hibah" value="{{ old('sumber_dana', $barang?->sumber_dana) }}"></div>
            <div class="form-group inventory-form-wide"><label for="spesifikasi">Spesifikasi / Keterangan</label><textarea id="spesifikasi" name="spesifikasi" rows="3" maxlength="5000">{{ old('spesifikasi', $barang?->spesifikasi) }}</textarea></div>
            <div class="form-group inventory-form-wide"><label for="catatan">Catatan</label><textarea id="catatan" name="catatan" rows="3" maxlength="5000">{{ old('catatan', $barang?->catatan) }}</textarea></div>
        </div>
        <div class="form-actions"><a href="{{ $barang ? route('admin.inventory.show', $barang->id) : route('admin.inventory.index') }}" class="btn-cancel">Batal</a><button class="btn-submit" type="submit">{{ $barang ? 'Simpan Perubahan' : 'Simpan Barang' }}</button></div>
    </form>
</section>
<script>
    const categorySelect = document.getElementById('kategori_id');
    const subcategorySelect = document.getElementById('subkategori_id');
    const initialSubcategory = subcategorySelect.value;

    function filterSubcategories() {
        const categoryId = categorySelect.value;
        let selectedIsVisible = false;

        Array.from(subcategorySelect.options).forEach((option) => {
            if (!option.dataset.kategori) {
                option.hidden = false;
                return;
            }

            option.hidden = option.dataset.kategori !== categoryId;
            if (option.value === subcategorySelect.value && !option.hidden) {
                selectedIsVisible = true;
            }
        });

        if (!selectedIsVisible && subcategorySelect.value !== initialSubcategory) {
            subcategorySelect.value = '';
        } else if (!selectedIsVisible && subcategorySelect.value === initialSubcategory) {
            const initialOption = subcategorySelect.querySelector(`option[value="${initialSubcategory}"]`);
            if (initialOption && initialOption.hidden) {
                subcategorySelect.value = '';
            }
        }
    }

    categorySelect.addEventListener('change', filterSubcategories);
    filterSubcategories();
</script>
@endsection
