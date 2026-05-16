<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Specialite extends Model
{
    public $timestamps = true; // Déjà présent, laissé tel quel
    protected $fillable = [
        'name',
        'filiere_id',
        'status',
        'price'
    ];

    protected $casts = [
        'status' => 'string',
        'price' => 'float', // Ajout pour caster price en float si c'est une valeur numérique
    ];

    public function filiere()
    {
        return $this->belongsTo(Filiere::class, 'filiere_id');
    }

    public function salles()
    {
        return $this->hasMany(Salle::class, 'specialite_id');
    }

    // Relation avec Ue (si besoin)
    public function ues()
    {
        return $this->hasMany(Ue::class, 'specialite_id');
    }
}
