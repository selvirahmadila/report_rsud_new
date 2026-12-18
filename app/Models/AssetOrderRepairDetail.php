<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetOrderRepairDetail extends Model
{
    protected $table = 'barang_order_perbaikan_detail';

    protected $fillable = ['barang_order_perbaikan_id', 'asset_id', 'barang_id', 'ruangan_pelapor_id', 'kondisi_asset_sebelum_order', 'deskripsi_kerusakan'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOrder::class, 'barang_order_perbaikan_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function ruanganPelapor(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_pelapor_id');
    }
}
