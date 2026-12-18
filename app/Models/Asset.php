<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Asset extends Model
{
    protected $table = 'asset';

    protected $fillable = [
        'barang_id', 'legacy_barang_id', 'ruangan_id', 'penanggung_jawab_id', 'kondisi', 'status',
    ];

    protected function casts(): array
    {
        return [
        ];
    }

    public function detail(): HasOne
    {
        return $this->hasOne(AssetDetail::class, 'asset_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penanggung_jawab_id');
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(AssetMutationDetail::class, 'asset_id')->latest('created_at');
    }

    public function disposals(): HasMany
    {
        return $this->hasMany(AssetDisposalDetail::class, 'asset_id')->latest('created_at');
    }

    public function maintenanceOrders(): HasMany
    {
        return $this->hasMany(AssetOrderRepairDetail::class, 'asset_id')->latest('created_at');
    }

    public function getMerekAttribute(): ?string
    {
        return $this->detail?->merek;
    }

    public function getModelAttribute(): ?string
    {
        return $this->detail?->model;
    }

    public function getNomorSeriAttribute(): ?string
    {
        return $this->detail?->nomor_seri;
    }

    public function getTanggalPerolehanAttribute(): mixed
    {
        return $this->detail?->tanggal_perolehan;
    }

    public function getHargaPerolehanAttribute(): mixed
    {
        return $this->detail?->harga_perolehan;
    }

    public function getSumberDanaAttribute(): ?string
    {
        return $this->detail?->sumber_dana;
    }

    public function getCatatanAttribute(): ?string
    {
        return $this->detail?->catatan;
    }
}
