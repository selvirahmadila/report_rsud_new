@extends('layouts.app')

@section('title', 'Data Barang - Layanan Pelaporan')

@section('content')
<div class="topbar topbar-actions">
    <div><h1>Inventaris Barang</h1><p>Kelola data barang dan kategorinya. Kondisi dan penanggung jawab tercatat melalui riwayat laporan.</p></div>
    <a class="btn-submit" href="{{ route('admin.inventory.create') }}">+ Tambah Barang</a>
</div>

<section class="account-management-card">
    <p>Total barang: <strong>{{ $totalBarang }}</strong></p>
    <form method="GET" action="{{ route('admin.inventory.index') }}" class="account-filter report-filter">
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama barang atau nomor seri">
        <select name="kategori"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(($filters['kategori'] ?? '') == $category->id)>{{ $category->nama_kategori }}</option>@endforeach</select>
        <select name="subkategori"><option value="">Semua subkategori</option>@foreach ($subcategories as $subcategory)<option value="{{ $subcategory->id }}" @selected(($filters['subkategori'] ?? '') == $subcategory->id)>{{ $subcategory->kategori?->nama_kategori }} · {{ $subcategory->nama_subkategori }}</option>@endforeach</select>
        <button type="submit" class="btn-search">Filter</button>
    </form>
    <div class="table-wrapper"><table class="account-table inventory-table">
        <thead><tr><th>Nama Barang</th><th>Kategori</th><th>Subkategori</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($barang as $item)
            <tr>
                <td><strong>{{ $item->nama_barang }}</strong></td><td>{{ $item->kategori?->nama_kategori ?? '-' }}</td><td>{{ $item->subkategori?->nama_subkategori ?? '-' }}</td>
                <td><a href="{{ route('admin.inventory.show', $item->id) }}">Detail</a> · <a href="{{ route('admin.inventory.edit', $item->id) }}">Edit</a></td>
            </tr>
        @empty
            <tr><td colspan="4" class="inventory-empty">Belum ada barang. Tambahkan barang pertama untuk memulai pencatatan inventaris.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @include('partials.pagination', ['paginator' => $barang])
</section>
@endsection
