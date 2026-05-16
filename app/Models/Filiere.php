<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Filiere extends Model
{
    protected $fillable = [
        'name',
        'cycle_id',
        'institution',
        'status'
    ];

    protected $casts = [
        'institution' => 'string',
        'status' => 'string',
    ];

    public $timestamps = true; // Ajout des timestamps

    public function cycle()
    {
        return $this->belongsTo(Cycle::class, 'cycle_id');
    }

    public function specialites()
    {
        return $this->hasMany(Specialite::class, 'filiere_id');
    }

    public function salles()
    {
        return $this->hasMany(Salle::class, 'filiere_id');
    }

    // Relation avec Ue (si besoin)
    public function ues()
    {
        return $this->hasMany(Ue::class, 'filiere_id');
    }
}
