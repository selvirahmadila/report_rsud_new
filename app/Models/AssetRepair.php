<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetRepair extends Model
{
    protected $table = 'barang_perbaikan';

    protected $fillable = [
        'barang_order_perbaikan_id', 'teknisi_user_id', 'ditugaskan_oleh_id', 'status', 'tanggal_mulai', 'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'datetime', 'tanggal_selesai' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(MaintenanceOrder::class, 'barang_order_perbaikan_id');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teknisi_user_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(AssetRepairDetail::class, 'barang_perbaikan_id')->latest('tanggal_perbaikan');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssetRepairHistory::class, 'barang_perbaikan_id')->oldest('created_at');
    }

    public function getTindakanPerbaikanAttribute(): ?string
    {
        return $this->details->first()?->tindakan_perbaikan;
    }

    public function getTanggalPerbaikanAttribute(): mixed
    {
        return $this->details->first()?->tanggal_perbaikan;
    }

    public function getBiayaAttribute(): mixed
    {
        return $this->details->first()?->biaya;
    }

    public function getHasilPerbaikanAttribute(): ?string
    {
        return $this->details->first()?->hasil_perbaikan;
    }
}
