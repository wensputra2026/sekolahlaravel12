<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuruWaliSk extends Model
{
    protected $table = 'guru_wali_sk';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
            'ekuivalensi_jtm' => 'integer',
        ];
    }

    public function penugasan()
    {
        return $this->hasMany(GuruWaliPenugasan::class, 'sk_id');
    }
}
