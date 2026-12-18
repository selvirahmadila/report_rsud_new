<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected $table = 'reports';

    protected $fillable = [
        'user_id',
        'jenis_laporan',
        'judul',
        'ruangan',
        'ruangan_id',
        'barang_id',
        'penindak_id',
        'deskripsi',
        'foto',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function historiPerbaikan(): HasMany
    {
        return $this->hasMany(HistoriPerbaikanBarang::class, 'report_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penindak_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ReportAction::class)->orderBy('created_at')->orderBy('id');
    }
}
