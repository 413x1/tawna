<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['dibaca_at' => 'datetime', 'surel_terkirim_at' => 'datetime'];
}
