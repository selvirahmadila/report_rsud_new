<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceOrder extends Model
{
    protected $table = 'barang_order_perbaikan';

    protected $fillable = [
        'pelapor_id', 'judul', 'tujuan_pelaporan', 'ditangani_oleh_id', 'status', 'tanggal_pengajuan', 'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'tanggal_selesai' => 'datetime',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(AssetOrderRepairDetail::class, 'barang_order_perbaikan_id');
    }

    public function getAssetAttribute(): ?Asset
    {
        return $this->details->first()?->asset;
    }

    public function getBarangAttribute(): ?Barang
    {
        $detail = $this->details->first();

        return $detail?->barang ?? $detail?->asset?->barang;
    }

    public function getDeskripsiKerusakanAttribute(): ?string
    {
        return $this->details->first()?->deskripsi_kerusakan;
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function ditanganiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh_id');
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(AssetRepair::class, 'barang_order_perbaikan_id')->latest('created_at');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MaintenanceOrderHistory::class, 'barang_order_perbaikan_id')->oldest('created_at');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(AssetOrderRepairPhoto::class, 'barang_order_perbaikan_id')->oldest('created_at');
    }
}
