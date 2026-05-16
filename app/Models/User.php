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
        'matricule',
        'section_id',
        'cycle_id',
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

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Define the relationship with Section.
     */
    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * Define the relationship with Configuration.
     */
    public function configuration()
    {
        return $this->belongsTo(Configuration::class, 'configuration_id');
    }

    /**
     * Define the relationship with Cycle.
     */
    public function cycle()
    {
        return $this->belongsTo(Cycle::class, 'cycle_id');
    }

    /**
     * Define the relationship with Region.
     */
    public function region()
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    /**
     * Define the relationship with Department.
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Define the relationship with Arrondissement.
     */
    public function arrondissement()
    {
        return $this->belongsTo(Arrondissement::class, 'arrondissement_id');
    }

    /**
     * Define the relationship with Support.
     */
    public function supports()
    {
        return $this->hasMany(Support::class, 'user_id');
    }
}
