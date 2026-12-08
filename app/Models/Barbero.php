<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barbero extends Model
{
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;

    protected $table = 'barberos';
    protected $fillable = ['user_id', 'nombre', 'telefono', 'activo'];
    protected $casts = ['activo' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function horarios()
    {
        return $this->hasMany(Horario::class, 'barbero_id')->orderBy('dia_semana')->orderBy('hora_inicio');
    }

    public function citas()
    {
        return $this->hasMany(Cita::class, 'barbero_id');
    }
}
