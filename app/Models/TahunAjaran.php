<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunAjaran extends Model
{
    protected $table = 'school_years';
    public $timestamps = false;

    protected $fillable = [
        'year',
        'semester',
        'status',
    ];

    public static function current(): ?self
    {
        $active = function_exists('active_school_year') ? active_school_year() : null;
        if ($active && isset($active->id)) {
            return static::find($active->id) ?? static::where('status', 'Active')->first();
        }
        return static::where('status', 'Active')->first() ?? static::orderByDesc('id')->first();
    }

    public static function getActive()
    {
        return static::current();
    }

    public function guruWaliPenugasan()
    {
        return $this->hasMany(GuruWaliPenugasan::class, 'school_year_id');
    }
}
