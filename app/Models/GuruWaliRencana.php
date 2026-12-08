<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuruWaliRencana extends Model
{
    protected $table = 'guru_wali_rencana';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function gtk()
    {
        return $this->belongsTo(Gtk::class, 'gtk_id');
    }
}
