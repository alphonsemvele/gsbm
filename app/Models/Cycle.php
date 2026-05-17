<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cycle extends Model
{
    protected $fillable = [
        'name',
        'section_id',
        'file',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public $timestamps = true;

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function classes()
    {
        return $this->hasMany(Classe::class, 'cycle_id');
    }
}
