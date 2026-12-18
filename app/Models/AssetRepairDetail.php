<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetRepairDetail extends Model
{
    protected $table = 'barang_perbaikan_detail';

    protected $fillable = ['barang_perbaikan_id', 'tindakan_perbaikan', 'tanggal_perbaikan', 'biaya', 'hasil_perbaikan', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal_perbaikan' => 'datetime', 'biaya' => 'decimal:2'];
    }

    public function repair(): BelongsTo
    {
        return $this->belongsTo(AssetRepair::class, 'barang_perbaikan_id');
    }
}
