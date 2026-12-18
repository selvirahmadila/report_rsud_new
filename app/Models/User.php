<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    public $timestamps = false;

    protected $fillable = [
        'pegawai_id',
        'ruangan_id',
        'unit_id',
        'username',
        'password',
        'name',
        'role',
        'is_super_user',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'is_super_user' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function permissions(): BelongsToMany
    {
        $pivotTable = Schema::hasTable('user_menu_permissions') ? 'user_menu_permissions' : 'user_permissions';
        $relation = $this->belongsToMany(Permission::class, $pivotTable, 'user_id', 'permission_id');

        return $pivotTable === 'user_menu_permissions' ? $relation->withPivot('menu_id') : $relation;
    }

    public function hasPermission(string $permissionKey): bool
    {
        if ($this->is_super_user) {
            return true;
        }

        if ($this->relationLoaded('permissions')) {
            return $this->permissions->contains('permission_key', $permissionKey);
        }

        return $this->permissions()->where('permission_key', $permissionKey)->exists();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function handledReports(): HasMany
    {
        return $this->hasMany(Report::class, 'penindak_id');
    }

    public function barangTanggungJawab(): HasMany
    {
        return $this->hasMany(Asset::class, 'penanggung_jawab_id');
    }

    public function historiPerbaikanDitangani(): HasMany
    {
        return $this->hasMany(HistoriPerbaikanBarang::class, 'penanggung_jawab_id');
    }

    public function reportActions(): HasMany
    {
        return $this->hasMany(ReportAction::class);
    }
}
