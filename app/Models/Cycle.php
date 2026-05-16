<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cycle extends Model
{
    protected $fillable = [
        'name',
        'section_id',
        'file',
        'status'
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public $timestamps = true;

    // Ajout de la relation manquante
    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }
}
