<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Barang;
use App\Models\KategoriBarang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterBarangController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['nullable', 'integer', 'exists:barang_kategori,id'],
        ]);

        $barang = Barang::query()
            ->with('kategori', 'subkategori')
            ->withCount('assets')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($itemQuery) use ($search): void {
                    $itemQuery->where('nama_barang', 'like', "%{$search}%");
                });
            })
            ->when($filters['kategori_id'] ?? null, fn ($query, int $categoryId) => $query->where('barang_kategori_id', $categoryId))
            ->orderBy('nama_barang')
            ->paginate(20)
            ->withQueryString();

        return view('admin.master.barang.index', [
            'barang' => $barang,
            'categories' => KategoriBarang::query()->orderBy('nama_kategori')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.master.barang.form', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->databaseBarangFields($this->validateBarang($request));
        Barang::create($validated);

        return redirect()->route('master.barang.index')->with('success', 'Master barang berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        return view('admin.master.barang.form', $this->formData(Barang::findOrFail($id)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $barang = Barang::findOrFail($id);
        $barang->update($this->databaseBarangFields($this->validateBarang($request, $barang)));

        return redirect()->route('master.barang.index')->with('success', 'Master barang berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $barang = Barang::findOrFail($id);
        $isReferenced = Asset::query()->where('barang_id', $barang->id)->exists()
            || $barang->orderPerbaikanDetails()->exists()
            || $barang->reports()->exists()
            || $barang->historiPerbaikan()->exists();

        if ($isReferenced) {
            return back()->with('error', 'Master barang yang sudah dipakai asset, laporan, order perbaikan, atau histori tidak dapat dihapus.');
        }

        DB::transaction(static fn (): bool => (bool) $barang->delete());

        return redirect()->route('master.barang.index')->with('success', 'Master barang berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function formData(?Barang $barang = null): array
    {
        return [
            'barang' => $barang,
            'categories' => KategoriBarang::with('subkategori')->orderBy('nama_kategori')->get(),
        ];
    }

    /** @return array<string, mixed> */
    private function validateBarang(Request $request, ?Barang $barang = null): array
    {
        return $request->validate([
            'nama_barang' => ['required', 'string', 'max:150'],
            'kategori_id' => ['required', 'integer', 'exists:barang_kategori,id'],
            'subkategori_id' => [
                'nullable',
                'integer',
                Rule::exists('barang_kategori_detail', 'id')->where('barang_kategori_id', $request->input('kategori_id')),
            ],
            'spesifikasi' => ['nullable', 'string', 'max:5000'],
            'satuan' => ['required', 'string', 'max:30'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    /** @param array<string, mixed> $fields
     *  @return array<string, mixed>
     */
    private function databaseBarangFields(array $fields): array
    {
        $fields['barang_kategori_id'] = $fields['kategori_id'];
        $fields['barang_kategori_detail_id'] = $fields['subkategori_id'] ?? null;
        unset($fields['kategori_id'], $fields['subkategori_id']);

        return $fields;
    }
}
