<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriBarang extends Model
{
    protected $table = 'barang_kategori';

    protected $fillable = ['nama_kategori', 'deskripsi'];

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'barang_kategori_id');
    }

    public function subkategori(): HasMany
    {
        return $this->hasMany(SubkategoriBarang::class, 'barang_kategori_id')->orderBy('nama_subkategori');
    }
}
