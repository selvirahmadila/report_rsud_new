<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetRepairHistory extends Model
{
    protected $table = 'barang_perbaikan_riwayat';

    public $timestamps = false;

    protected $fillable = ['barang_perbaikan_id', 'user_id', 'status', 'catatan', 'created_at'];

    public function repair(): BelongsTo
    {
        return $this->belongsTo(AssetRepair::class, 'barang_perbaikan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
