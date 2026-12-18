<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetMutation extends Model
{
    protected $table = 'asset_mutasi';

    protected $fillable = [
        'status', 'diajukan_oleh_id', 'disetujui_oleh_id', 'tanggal_pengajuan', 'tanggal_persetujuan', 'tanggal_selesai', 'keterangan',
    ];

    protected function casts(): array
    {
        return ['tanggal_pengajuan' => 'datetime', 'tanggal_persetujuan' => 'datetime', 'tanggal_selesai' => 'datetime'];
    }

    public function details(): HasMany
    {
        return $this->hasMany(AssetMutationDetail::class, 'asset_mutasi_id');
    }

    public function diajukanOleh(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh_id');
    }

    public function disetujuiOleh(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssetMutationHistory::class, 'asset_mutasi_id')->oldest('created_at');
    }

    public function getAssetAttribute(): ?Asset
    {
        return $this->details->first()?->asset;
    }

    public function getDariRuanganAttribute(): ?Ruangan
    {
        return $this->details->first()?->dariRuangan;
    }

    public function getKeRuanganAttribute(): ?Ruangan
    {
        return $this->details->first()?->keRuangan;
    }

    public function getDiubahOlehAttribute(): ?User
    {
        return $this->diajukanOleh;
    }

    public function getTanggalMutasiAttribute(): mixed
    {
        return $this->tanggal_selesai ?? $this->tanggal_pengajuan;
    }
}
