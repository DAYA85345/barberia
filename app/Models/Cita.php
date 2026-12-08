<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Las citas se crean y cambian SOLO mediante App\Services\ReservaService (con todas las reglas). */
class Cita extends Model
{
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $table = 'citas';
    protected $guarded = ['*'];   // evita asignación masiva por error

    public function cliente()  { return $this->belongsTo(Cliente::class, 'cliente_id'); }
    public function barbero()  { return $this->belongsTo(Barbero::class, 'barbero_id'); }
    public function servicio() { return $this->belongsTo(Servicio::class, 'servicio_id'); }
}
