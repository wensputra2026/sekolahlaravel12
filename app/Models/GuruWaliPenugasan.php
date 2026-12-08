<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuruWaliPenugasan extends Model
{
    protected $table = 'guru_wali_penugasan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function gtk()
    {
        return $this->belongsTo(Gtk::class, 'gtk_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function schoolYear()
    {
        return $this->belongsTo(TahunAjaran::class, 'school_year_id');
    }

    public function sk()
    {
        return $this->belongsTo(GuruWaliSk::class, 'sk_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }
}
