<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'lastname',
        'contact',
        'whatsapp',
        'email',
        'role',
        'subject',         // Matière enseignée (vacataires)
        'qualite',         // Libellé libre (ex: "Coordonnateur sécurité")
        'matricule',
        'section_id',
        'cycle_id',
        'classe_id',       // Nouvelle relation
        'image',
        'password',
        'region_id',
        'department_id',
        'arrondissement_id',
        'status',
        'father_name',
        'father_contact',
        'mother_name',
        'mother_contact',
        'configuration_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function cycle()
    {
        return $this->belongsTo(Cycle::class, 'cycle_id');
    }

    public function classe()
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    public function configuration()
    {
        return $this->belongsTo(Configuration::class, 'configuration_id');
    }

    public function region()
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function arrondissement()
    {
        return $this->belongsTo(Arrondissement::class, 'arrondissement_id');
    }

    public function supports()
    {
        return $this->hasMany(Support::class, 'user_id');
    }
}
