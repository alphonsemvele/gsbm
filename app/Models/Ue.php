<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ue extends Model
{
    protected $fillable = [
        "name",
        "code",
        "section_id",
        "status",
        "cycle_id",


    ];

    protected $casts = [
        'status' => 'string',
       
    ];

    public $timestamps = true; // Ajout des timestamps pour suivre la création et la mise à jour

    // Relation avec Specialite (si besoin)


    // Relation avec Cycle (indirecte via Filiere, mais optionnelle ici)
    public function cycle()
    {
        return $this->belongsTo(Cycle::class, 'cycle_id');
    }
public function cour()
    {
        return $this->hasMany(Cour::class, 'ue_id');
    }
    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

}
