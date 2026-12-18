<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    protected $table = 'barang';

    protected $fillable = [
        'nama_barang', 'barang_kategori_id', 'barang_kategori_detail_id', 'spesifikasi', 'satuan', 'keterangan',
    ];

    public function getMerekAttribute(): ?string
    {
        return $this->firstAssetDetail()?->merek;
    }

    public function getModelAttribute(): ?string
    {
        return $this->firstAssetDetail()?->model;
    }

    public function getNomorSeriAttribute(): ?string
    {
        return $this->firstAssetDetail()?->nomor_seri;
    }

    public function getTanggalPerolehanAttribute(): mixed
    {
        return $this->firstAssetDetail()?->tanggal_perolehan;
    }

    public function getHargaPerolehanAttribute(): mixed
    {
        return $this->firstAssetDetail()?->harga_perolehan;
    }

    public function getSumberDanaAttribute(): ?string
    {
        return $this->firstAssetDetail()?->sumber_dana;
    }

    public function getCatatanAttribute(): ?string
    {
        return $this->firstAssetDetail()?->catatan;
    }

    private function firstAssetDetail(): ?AssetDetail
    {
        $assets = $this->relationLoaded('assets') ? $this->assets : $this->assets()->with('detail')->get();

        return $assets->first()?->detail;
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriBarang::class, 'barang_kategori_id');
    }

    public function subkategori(): BelongsTo
    {
        return $this->belongsTo(SubkategoriBarang::class, 'barang_kategori_detail_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'barang_id');
    }

    public function orderPerbaikanDetails(): HasMany
    {
        return $this->hasMany(AssetOrderRepairDetail::class, 'barang_id');
    }

    public function historiPerbaikan(): HasMany
    {
        return $this->hasMany(HistoriPerbaikanBarang::class, 'barang_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'barang_id');
    }
}
