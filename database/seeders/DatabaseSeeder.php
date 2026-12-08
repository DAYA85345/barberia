<?php

namespace Database\Seeders;

use App\Models\Barbero;
use App\Models\Horario;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos iniciales. CAMBIA estas contraseñas (o define ADMIN_EMAIL / ADMIN_PASSWORD en el .env).
     */
    public function run(): void
    {
        // Administrador
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@barberia.local')],
            ['name' => 'Administrador', 'password' => env('ADMIN_PASSWORD', 'Admin12345!'), 'rol' => 'admin', 'activo' => true]
        );

        // Servicios de ejemplo
        foreach ([
            ['Corte clásico', 20, 30], ['Corte + barba', 30, 45], ['Arreglo de barba', 15, 20],
            ['Corte infantil', 15, 30], ['Perfilado y cejas', 10, 15],
        ] as [$nombre, $precio, $min]) {
            Servicio::updateOrCreate(['nombre' => $nombre], ['precio' => $precio, 'duracion_min' => $min, 'activo' => true]);
        }

        // Tres barberos, todos especialistas en todos los servicios, con horario de lunes a sábado.
        // (Cambia nombres, correos y contraseñas desde el panel: Barberos.)
        foreach ([
            ['barbero@barberia.local',  'Carlos Quispe'],
            ['barbero2@barberia.local', 'Luis Huamán'],
            ['barbero3@barberia.local', 'Jorge Mendoza'],
        ] as [$correo, $nombre]) {
            $user = User::updateOrCreate(
                ['email' => $correo],
                ['name' => $nombre, 'password' => 'Barbero12345!', 'rol' => 'barbero', 'activo' => true]
            );
            $barbero = Barbero::updateOrCreate(['user_id' => $user->id], ['nombre' => $nombre, 'activo' => true]);
            if (! $barbero->horarios()->exists()) {
                foreach (range(1, 6) as $dia) {
                    Horario::create(['barbero_id' => $barbero->id, 'dia_semana' => $dia, 'hora_inicio' => '09:00', 'hora_fin' => '13:00']);
                    Horario::create(['barbero_id' => $barbero->id, 'dia_semana' => $dia, 'hora_inicio' => '15:00', 'hora_fin' => '19:00']);
                }
            }
        }
    }
}
