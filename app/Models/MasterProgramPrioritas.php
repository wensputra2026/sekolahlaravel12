<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterProgramPrioritas extends Model
{
    protected $table = 'master_program_prioritas';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'urutan' => 'integer',
        ];
    }
}
