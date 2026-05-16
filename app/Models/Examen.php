<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Examen extends Model
{
    protected $fillable = [
        'cours_id',
        'date',

        'section_id', // Utilisé specialite_id comme spécifié
        'cycle_id',
        'salle_id',
        'heure',
        'status',
    ];

    // protected $timestamps = true;

    protected $casts = [
        'date' => 'date',
        'heure' => 'datetime:h:i', // Convertit en format horaire
    ];

    public function cours()
    {
        return $this->belongsTo(Cours::class, 'cours_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }


    public function cycle()
    {
        return $this->belongsTo(Cycle::class, 'cycle_id');
    }

    public function salle()
    {
        return $this->belongsTo(Salle::class, 'salle_id'); // Relation pour salle_id
    }
}
