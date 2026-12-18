<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

class Permission extends Model
{
    protected $fillable = ['permission_key', 'group_name', 'label', 'description'];

    public function users(): BelongsToMany
    {
        $pivotTable = Schema::hasTable('user_menu_permissions') ? 'user_menu_permissions' : 'user_permissions';
        $relation = $this->belongsToMany(User::class, $pivotTable, 'permission_id', 'user_id');

        return $pivotTable === 'user_menu_permissions' ? $relation->withPivot('menu_id') : $relation;
    }
}
