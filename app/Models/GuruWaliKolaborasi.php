<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuruWaliKolaborasi extends Model
{
    protected $table = 'guru_wali_kolaborasi';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'ditindaklanjuti_at' => 'datetime',
        ];
    }

    public function guruWali()
    {
        return $this->belongsTo(Gtk::class, 'guru_wali_id');
    }

    public function targetGtk()
    {
        return $this->belongsTo(Gtk::class, 'target_gtk_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}
