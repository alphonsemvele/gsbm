<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Classe extends Model
{
    protected $table = 'classes';

    protected $fillable = [
        'name',
        'code',
        'cycle_id',
        'section_id',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function cycle()
    {
        return $this->belongsTo(Cycle::class, 'cycle_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'classe_id');
    }
}
