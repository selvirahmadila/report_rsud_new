<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceOrderHistory extends Model
{
    protected $table = 'barang_order_perbaikan_riwayat';

    public $timestamps = false;

    protected $fillable = ['barang_order_perbaikan_id', 'changed_by_id', 'status', 'keterangan', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOrder::class, 'barang_order_perbaikan_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_id');
    }
}
