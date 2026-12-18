<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMutationDetail extends Model
{
    protected $table = 'asset_mutasi_detail';

    protected $fillable = ['asset_mutasi_id', 'asset_id', 'dari_ruangan_id', 'ke_ruangan_id'];

    public function mutation(): BelongsTo
    {
        return $this->belongsTo(AssetMutation::class, 'asset_mutasi_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function dariRuangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'dari_ruangan_id');
    }

    public function keRuangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ke_ruangan_id');
    }
}
