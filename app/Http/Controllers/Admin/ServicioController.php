<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServicioController extends Controller
{
    public function index()
    {
        return view('admin.servicios.index', ['servicios' => Servicio::orderBy('nombre')->get()]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        Servicio::create($datos);
        return redirect()->route('admin.servicios.index')->with('ok', 'Servicio creado.');
    }

    public function edit(Servicio $servicio)
    {
        return view('admin.servicios.edit', compact('servicio'));
    }

    public function update(Request $request, Servicio $servicio)
    {
        $servicio->update($this->validar($request, $servicio));
        return redirect()->route('admin.servicios.index')->with('ok', 'Servicio actualizado.');
    }

    public function destroy(Servicio $servicio)
    {
        if ($servicio->citas()->exists()) {
            return back()->with('error', 'Este servicio ya tiene citas registradas. Desactívalo en lugar de eliminarlo.');
        }
        $servicio->delete();
        return redirect()->route('admin.servicios.index')->with('ok', 'Servicio eliminado.');
    }

    private function validar(Request $request, ?Servicio $actual = null): array
    {
        $request->merge(['nombre' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nombre')))]);
        $d = $request->validate([
            'nombre'       => ['required', 'string', 'min:2', 'max:80', Rule::unique('servicios', 'nombre')->ignore($actual?->id)],
            'precio'       => ['required', 'numeric', 'min:0', 'max:9999.99', 'decimal:0,2'],
            'duracion_min' => ['required', 'integer', 'between:5,480', 'multiple_of:5'],
        ]);
        $d['activo'] = $request->boolean('activo');
        return $d;
    }
}
