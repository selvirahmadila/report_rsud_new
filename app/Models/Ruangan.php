<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Ruangan extends Model
{
    protected $table = 'ruangan';

    public $timestamps = false;

    protected $fillable = ['nama_ruangan'];

    public static function options(): Collection
    {
        return static::query()
            ->selectRaw('MIN(id) as id, nama_ruangan')
            ->groupBy('nama_ruangan')
            ->orderBy('nama_ruangan')
            ->get();
    }

    /** @return array<int, int> */
    public static function matchingIdsFor(int $id): array
    {
        $roomName = static::query()->whereKey($id)->value('nama_ruangan');

        if ($roomName === null) {
            return [];
        }

        return static::query()
            ->where('nama_ruangan', $roomName)
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn ($roomId): int => (int) $roomId)
            ->all();
    }

    public static function canonicalIdFor(int $id): int
    {
        $roomName = static::query()->whereKey($id)->value('nama_ruangan');

        abort_if($roomName === null, 404);

        return (int) static::query()
            ->where('nama_ruangan', $roomName)
            ->min('id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'ruangan_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'ruangan_id');
    }

    public function unitRoute(): HasOne
    {
        return $this->hasOne(RuanganUnitRoute::class, 'ruangan_id');
    }
}
