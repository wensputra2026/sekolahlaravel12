<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuruWaliLaporan extends Model
{
    protected $table = 'guru_wali_laporan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'validated_at' => 'datetime',
            'bulan' => 'integer',
        ];
    }

    public function gtk()
    {
        return $this->belongsTo(Gtk::class, 'gtk_id');
    }
}
