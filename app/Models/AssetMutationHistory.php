<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMutationHistory extends Model
{
    protected $table = 'asset_mutasi_riwayat';

    public $timestamps = false;

    protected $fillable = ['asset_mutasi_id', 'user_id', 'status', 'catatan', 'created_at'];

    public function mutation(): BelongsTo
    {
        return $this->belongsTo(AssetMutation::class, 'asset_mutasi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
