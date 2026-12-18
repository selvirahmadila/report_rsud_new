<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDetail extends Model
{
    protected $table = 'asset_detail';

    protected $primaryKey = 'asset_id';

    public $incrementing = false;

    protected $fillable = ['asset_id', 'merek', 'model', 'nomor_seri', 'tanggal_perolehan', 'harga_perolehan', 'sumber_dana', 'catatan'];

    protected function casts(): array
    {
        return ['tanggal_perolehan' => 'date', 'harga_perolehan' => 'decimal:2'];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }
}
