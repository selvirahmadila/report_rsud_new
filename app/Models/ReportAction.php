<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportAction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'report_id', 'user_id', 'aksi', 'status', 'catatan', 'foto', 'biaya_perbaikan', 'sumber_dana',
    ];

    protected function casts(): array
    {
        return ['biaya_perbaikan' => 'decimal:2'];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
