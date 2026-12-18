<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDisposalDetail extends Model
{
    protected $table = 'asset_pemusnahan_detail';

    protected $fillable = ['asset_pemusnahan_id', 'asset_id'];

    public function disposal(): BelongsTo
    {
        return $this->belongsTo(AssetDisposal::class, 'asset_pemusnahan_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }
}
