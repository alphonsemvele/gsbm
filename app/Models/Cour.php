<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cour extends Model
{
    protected $fillable = [
        'name',
        'section_id',
        'cycle_id',
        'ue_id',
        'responsable_id',
        'start',
        'end',
        'code',
        'formation_type',
        'credit',
        'status',
        'hour_number',
    ];

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function cycle()
    {
        return $this->belongsTo(Cycle::class, 'cycle_id');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function ue()
    {
        return $this->belongsTo(Ue::class, 'ue_id');
    }
}
