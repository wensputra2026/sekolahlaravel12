<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanPendampingan extends Model
{
    protected $table = 'catatan_pendampingan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'target_tanggal_tindak_lanjut' => 'date',
            'visibilitas_siswa' => 'boolean',
            'archived_at' => 'datetime',
            'tugas_ke' => 'integer',
        ];
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function gtk()
    {
        return $this->belongsTo(Gtk::class, 'guru_wali_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function programPrioritas()
    {
        return $this->belongsTo(MasterProgramPrioritas::class, 'program_prioritas_id');
    }
}
