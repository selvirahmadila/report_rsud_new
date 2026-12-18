<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pegawai extends Model
{
    protected $table = 'pegawai';

    public $timestamps = false;

    protected $fillable = [
        'nip',
        'nama',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }
}