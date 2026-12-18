<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubkategoriBarang extends Model
{
    protected $table = 'barang_kategori_detail';

    protected $fillable = ['barang_kategori_id', 'nama_subkategori'];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriBarang::class, 'barang_kategori_id');
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'barang_kategori_detail_id');
    }
}
