<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Section extends Model
{
    protected $fillable = ['name', 'abbreviation', 'code', 'status'];

    protected $casts = [
        'status' => 'string',
    ];

   
    public function cycles()
    {
        return $this->hasMany(Cycle::class, 'section_id');
    }
    public function Ue()
    {
        return $this->hasMany(Ue::class, 'section_id');
    }
    public function Salle()
    {
        return $this->hasMany(Salle::class,);
    }

     public function examen()
    {
        return $this->belongsTo(Examen::class, 'section_id');
    }
}
