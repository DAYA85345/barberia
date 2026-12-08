<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = null;

    protected $table = 'servicios';
    protected $fillable = ['nombre', 'precio', 'duracion_min', 'activo'];
    protected $casts = ['precio' => 'decimal:2', 'activo' => 'boolean'];

    public function citas()
    {
        return $this->hasMany(Cita::class, 'servicio_id');
    }
}
