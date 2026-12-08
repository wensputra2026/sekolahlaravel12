<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gtk extends Model
{
    protected $table = 'gtk';
    public $timestamps = false;

    protected $guarded = ['id'];

    public function kelasWali()
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    public function siswaBimbingan()
    {
        return $this->hasMany(Siswa::class, 'guru_wali_id');
    }

    public function anakWali()
    {
        return $this->hasMany(Siswa::class, 'guru_wali_id');
    }

    public function penugasanGuruWali()
    {
        return $this->hasMany(GuruWaliPenugasan::class, 'gtk_id');
    }

    public function catatanPendampingan()
    {
        return $this->hasMany(CatatanPendampingan::class, 'guru_wali_id');
    }
}
