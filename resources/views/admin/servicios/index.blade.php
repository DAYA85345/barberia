@extends('layouts.app')
@section('titulo', 'Servicios')
@section('contenido')
<h1 class="h3">Servicios</h1>

<form method="post" action="{{ route('admin.servicios.store') }}" class="card p-3 mb-4">
  @csrf
  <h2 class="h6">Nuevo servicio</h2>
  <div class="row g-3 align-items-end">
    <div class="col-md-5"><label class="form-label" for="nombre">Nombre</label>
      <input class="form-control" id="nombre" name="nombre" required minlength="2" maxlength="80" value="{{ old('nombre') }}"></div>
    <div class="col-md-2"><label class="form-label" for="precio">Precio (S/)</label>
      <input class="form-control" id="precio" name="precio" type="number" required min="0" max="9999.99" step="0.01" value="{{ old('precio') }}"></div>
    <div class="col-md-2"><label class="form-label" for="duracion_min">Duración (min)</label>
      <input class="form-control" id="duracion_min" name="duracion_min" type="number" required min="5" max="480" step="5" value="{{ old('duracion_min') }}"></div>
    <div class="col-md-1"><div class="form-check"><input class="form-check-input" type="checkbox" id="activo" name="activo" value="1" checked><label class="form-check-label" for="activo">Activo</label></div></div>
    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Guardar</button></div>
  </div>
  <p class="text-secondary small mt-2 mb-0">Duración de 5 a 480 minutos, de 5 en 5. Precio de 0 a 9999.99.</p>
</form>

<div class="table-responsive">
  <table class="table align-middle">
    <thead><tr><th>Nombre</th><th>Precio</th><th>Duración</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @forelse ($servicios as $s)
      <tr class="{{ $s->activo ? '' : 'text-secondary' }}">
        <td>{{ $s->nombre }}</td>
        <td>S/ {{ number_format($s->precio, 2) }}</td>
        <td>{{ $s->duracion_min }} min</td>
        <td>{{ $s->activo ? 'Activo' : 'Inactivo' }}</td>
        <td class="text-end">
          <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.servicios.edit', $s) }}">Editar</a>
          <form class="d-inline" method="post" action="{{ route('admin.servicios.destroy', $s) }}" onsubmit="return confirm('¿Eliminar este servicio?')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="text-secondary">Aún no hay servicios.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
