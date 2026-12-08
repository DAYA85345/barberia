<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barbero;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BarberoController extends Controller
{
    public function index()
    {
        return view('admin.barberos.index', ['barberos' => Barbero::with('user')->orderBy('nombre')->get()]);
    }

    /** Crea el barbero y su cuenta de acceso (rol barbero). */
    public function store(Request $request)
    {
        $request->merge(['nombre' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nombre')))]);
        $d = $request->validate([
            'nombre'   => ['required', 'string', 'min:2', 'max:80', "regex:/^[\\pL][\\pL\\s.'-]*$/u"],
            'telefono' => ['nullable', 'regex:/^[0-9+ ]{7,15}$/'],
            'email'    => ['required', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'max:72', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
        ]);

        DB::transaction(function () use ($d) {
            $user = User::create([
                'name' => $d['nombre'], 'email' => $d['email'], 'password' => $d['password'],
                'rol' => 'barbero', 'activo' => true,
            ]);
            Barbero::create(['user_id' => $user->id, 'nombre' => $d['nombre'], 'telefono' => $d['telefono'] ?? null, 'activo' => true]);
        });
        return redirect()->route('admin.barberos.index')->with('ok', 'Barbero creado. Ahora asígnale su horario.');
    }

    public function edit(Barbero $barbero)
    {
        return view('admin.barberos.edit', compact('barbero'));
    }

    public function update(Request $request, Barbero $barbero)
    {
        $request->merge(['nombre' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nombre')))]);
        $d = $request->validate([
            'nombre'   => ['required', 'string', 'min:2', 'max:80', "regex:/^[\\pL][\\pL\\s.'-]*$/u"],
            'telefono' => ['nullable', 'regex:/^[0-9+ ]{7,15}$/'],
            'email'    => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($barbero->user_id)],
            'password' => ['nullable', 'string', 'min:10', 'max:72', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
        ]);
        $activo = $request->boolean('activo');

        // No se puede desactivar a un barbero con citas por venir.
        if (! $activo && $barbero->activo) {
            $pendientes = $barbero->citas()->whereIn('estado', ['pendiente', 'confirmada'])->where('fecha', '>=', date('Y-m-d'))->count();
            if ($pendientes > 0) {
                return back()->withInput()->with('error', "Tiene $pendientes cita(s) pendientes por venir. Cancélalas o atiéndelas antes de desactivarlo.");
            }
        }

        DB::transaction(function () use ($barbero, $d, $activo) {
            $barbero->update(['nombre' => $d['nombre'], 'telefono' => $d['telefono'] ?? null, 'activo' => $activo]);
            if ($barbero->user) {
                $cambios = ['name' => $d['nombre'], 'activo' => $activo];
                if (! empty($d['email'])) {
                    $cambios['email'] = $d['email'];
                }
                if (! empty($d['password'])) {
                    $cambios['password'] = $d['password'];
                }
                $barbero->user->update($cambios);
            }
        });
        return redirect()->route('admin.barberos.index')->with('ok', 'Barbero actualizado.');
    }
}
