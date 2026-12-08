<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $table = 'siswa';

    protected $guarded = ['id'];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }

    public function guruWali()
    {
        return $this->belongsTo(Gtk::class, 'guru_wali_id');
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'school_year_id');
    }

    public function penugasanGuruWali()
    {
        return $this->hasMany(GuruWaliPenugasan::class, 'siswa_id');
    }

    public function catatanPendampingan()
    {
        return $this->hasMany(CatatanPendampingan::class, 'siswa_id');
    }

    public function getStudentKeyAttribute(): string
    {
        $nisn = trim((string) ($this->nisn ?? ''));
        if ($nisn !== '') {
            return 'NISN:' . $nisn;
        }
        $nipd = trim((string) ($this->nipd ?? ''));
        if ($nipd !== '') {
            return 'NIPD:' . $nipd;
        }
        return 'ROW:' . $this->id;
    }
}
