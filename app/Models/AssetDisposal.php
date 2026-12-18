<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetDisposal extends Model
{
    protected $table = 'asset_pemusnahan';

    protected $fillable = ['status', 'diajukan_oleh_id', 'disetujui_oleh_id', 'tanggal_pengajuan', 'tanggal_persetujuan', 'tanggal_selesai', 'alasan', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal_pengajuan' => 'date', 'tanggal_persetujuan' => 'date', 'tanggal_selesai' => 'date'];
    }

    public function details(): HasMany
    {
        return $this->hasMany(AssetDisposalDetail::class, 'asset_pemusnahan_id');
    }

    public function diajukanOleh(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssetDisposalHistory::class, 'asset_pemusnahan_id')->oldest('created_at');
    }

    public function getAssetAttribute(): ?Asset
    {
        return $this->details->first()?->asset;
    }

    public function getDicatatOlehAttribute(): ?User
    {
        return $this->diajukanOleh;
    }

    public function getTanggalPemusnahanAttribute(): mixed
    {
        return $this->tanggal_selesai ?? $this->tanggal_pengajuan;
    }
}
