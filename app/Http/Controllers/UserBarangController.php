<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KategoriBarang;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserBarangController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer', 'exists:barang_kategori,id'],
            'subkategori' => ['nullable', 'integer', 'exists:barang_kategori_detail,id'],
        ]);

        $barang = Barang::with(['kategori', 'subkategori', 'assets.detail'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($itemQuery) use ($search): void {
                    $itemQuery->where('nama_barang', 'like', "%{$search}%")
                        ->orWhereHas('assets.detail', fn ($detailQuery) => $detailQuery->where('nomor_seri', 'like', "%{$search}%"));
                });
            })
            ->when($filters['kategori'] ?? null, fn ($query, int $categoryId) => $query->where('barang_kategori_id', $categoryId))
            ->when($filters['subkategori'] ?? null, fn ($query, int $subcategoryId) => $query->where('barang_kategori_detail_id', $subcategoryId))
            ->orderBy('nama_barang')
            ->paginate(20)
            ->withQueryString();

        return view('user.inventory.index', [
            'barang' => $barang,
            'categories' => KategoriBarang::orderBy('nama_kategori')->get(),
            'subcategories' => \App\Models\SubkategoriBarang::with('kategori')->orderBy('nama_subkategori')->get(),
            'filters' => $filters,
        ]);
    }
}
