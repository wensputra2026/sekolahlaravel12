<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuruWaliKomunikasiOrtu extends Model
{
    protected $table = 'guru_wali_komunikasi_ortu';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function guruWali()
    {
        return $this->belongsTo(Gtk::class, 'guru_wali_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}
