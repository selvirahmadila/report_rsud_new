<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDisposalHistory extends Model
{
    protected $table = 'asset_pemusnahan_riwayat';

    public $timestamps = false;

    protected $fillable = ['asset_pemusnahan_id', 'user_id', 'status', 'catatan', 'created_at'];

    public function disposal(): BelongsTo
    {
        return $this->belongsTo(AssetDisposal::class, 'asset_pemusnahan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
