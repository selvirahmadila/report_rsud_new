<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\SubkategoriBarang;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterBarangRsudSeeder extends Seeder
{
    public function run(): void
    {
        $source = database_path('seeders/data/master_barang_rsud.json');
        $master = json_decode(file_get_contents($source), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($master): void {
            $categoryIds = [];
            foreach ($master['categories'] as $categoryData) {
                $category = KategoriBarang::query()->firstOrCreate(
                    ['nama_kategori' => $categoryData['name']],
                );
                $categoryIds[$categoryData['name']] = $category->id;
            }

            $subcategoryIds = [];
            foreach ($master['items'] as $itemData) {
                $categoryId = $categoryIds[$itemData['category']];
                $subcategory = SubkategoriBarang::query()->firstOrCreate([
                    'barang_kategori_id' => $categoryId,
                    'nama_subkategori' => $itemData['subcategory'],
                ]);
                $subcategoryIds[$itemData['category'] . '|' . $itemData['subcategory']] = $subcategory->id;
            }

            foreach ($master['items'] as $itemData) {
                Barang::query()->firstOrCreate(
                    [
                        'nama_barang' => $itemData['name'],
                        'barang_kategori_id' => $categoryIds[$itemData['category']],
                        'barang_kategori_detail_id' => $subcategoryIds[$itemData['category'] . '|' . $itemData['subcategory']],
                    ],
                );
            }

            foreach (['Perangkat IT dan Jaringan', 'Peralatan Medis', 'Mebel dan Perlengkapan'] as $sampleCategoryName) {
                $sampleCategory = KategoriBarang::query()->where('nama_kategori', $sampleCategoryName)->first();
                if ($sampleCategory !== null && !$sampleCategory->barang()->exists() && !$sampleCategory->subkategori()->exists()) {
                    $sampleCategory->delete();
                }
            }
        });
    }
}
