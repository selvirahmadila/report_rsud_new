@extends('layouts.app')

@section('title', 'Kategori Barang - Layanan Pelaporan')

@section('content')
<div class="topbar"><h1>Kategori Barang</h1><p>Kelompokkan inventaris agar data barang mudah dicari dan dilaporkan.</p></div>
<section class="account-management-card inventory-category-create">
    <h2>Tambah Kategori</h2>
    <form method="POST" action="{{ route('admin.inventory.categories.store') }}" class="inventory-category-form">
        @csrf
        <div class="form-group"><label for="nama_kategori">Nama Kategori</label><input id="nama_kategori" name="nama_kategori" maxlength="100" required value="{{ old('nama_kategori') }}"></div>
        <div class="form-group"><label for="deskripsi">Deskripsi</label><input id="deskripsi" name="deskripsi" maxlength="2000" value="{{ old('deskripsi') }}"></div>
        <button type="submit" class="btn-submit">Simpan Kategori</button>
    </form>
</section>

<section class="account-management-card">
    <h2>Daftar Kategori</h2>
    <div class="table-wrapper"><table class="account-table">
        <thead><tr><th>Kategori & Subkategori</th><th>Deskripsi</th><th>Jumlah Barang</th><th>Perbarui</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($categories as $category)
            <tr>
                <td><form id="category-{{ $category->id }}" method="POST" action="{{ route('admin.inventory.categories.update', $category->id) }}">@csrf @method('PUT')<input name="nama_kategori" value="{{ $category->nama_kategori }}" maxlength="100" required></form>
                    <div class="inventory-subcategories"><strong>Subkategori</strong>
                        @forelse ($category->subkategori as $subcategory)
                            <div class="inventory-subcategory-row">
                                <form id="subcategory-{{ $subcategory->id }}" method="POST" action="{{ route('admin.inventory.subcategories.update', $subcategory->id) }}">@csrf @method('PUT')<input name="nama_subkategori" value="{{ $subcategory->nama_subkategori }}" maxlength="150" required></form>
                                <button form="subcategory-{{ $subcategory->id }}" class="btn-search" type="submit">Simpan</button>
                                @if ($subcategory->barang_count === 0)
                                    <form method="POST" action="{{ route('admin.inventory.subcategories.delete', $subcategory->id) }}" onsubmit="return confirm('Hapus subkategori ini?')">@csrf @method('DELETE')<button type="submit" class="btn-cancel-report">Hapus</button></form>
                                @else
                                    <span class="muted-text">{{ $subcategory->barang_count }} barang</span>
                                @endif
                            </div>
                        @empty
                            <span class="muted-text">Belum ada subkategori.</span>
                        @endforelse
                        <form method="POST" action="{{ route('admin.inventory.subcategories.store') }}" class="inventory-subcategory-row">@csrf<input type="hidden" name="kategori_id" value="{{ $category->id }}"><input name="nama_subkategori" maxlength="150" placeholder="Nama subkategori" required><button type="submit" class="btn-search">Tambah</button></form>
                    </div>
                </td>
                <td><input form="category-{{ $category->id }}" name="deskripsi" value="{{ $category->deskripsi }}" maxlength="2000"></td>
                <td>{{ $category->barang_count }}</td>
                <td><button form="category-{{ $category->id }}" class="btn-search" type="submit">Simpan</button></td>
                <td>
                    @if ($category->barang_count === 0 && $category->subkategori->isEmpty())
                        <form method="POST" action="{{ route('admin.inventory.categories.delete', $category->id) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button type="submit" class="btn-cancel-report">Hapus</button></form>
                    @else
                        <span class="muted-text">Digunakan</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada kategori barang.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
@endsection
