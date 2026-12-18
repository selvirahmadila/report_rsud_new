<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriPerbaikanBarang extends Model
{
    protected $table = 'barang_perbaikan_histori_lama';

    protected $fillable = [
        'barang_id', 'report_id', 'dicatat_oleh_id', 'penanggung_jawab_id', 'deskripsi_kerusakan',
        'status', 'tanggal_lapor', 'tanggal_perbaikan', 'biaya_perbaikan', 'sumber_dana', 'penyedia_jasa', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lapor' => 'datetime',
            'tanggal_perbaikan' => 'datetime',
            'biaya_perbaikan' => 'decimal:2',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'report_id');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penanggung_jawab_id');
    }

    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh_id');
    }
}
