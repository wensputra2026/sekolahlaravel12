<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alumni extends Model
{
    protected $table = 'alumni';

    protected $guarded = ['id'];

    public function kelasTerakhir()
    {
        return $this->belongsTo(Kelas::class, 'kelas_terakhir_id');
    }
}
