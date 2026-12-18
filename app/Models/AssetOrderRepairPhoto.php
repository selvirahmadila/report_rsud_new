<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetOrderRepairPhoto extends Model
{
    protected $table = 'barang_order_perbaikan_foto';

    protected $fillable = [
        'barang_order_perbaikan_id', 'uploaded_by_id', 'path', 'original_name', 'mime_type', 'file_size',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOrder::class, 'barang_order_perbaikan_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }
}
