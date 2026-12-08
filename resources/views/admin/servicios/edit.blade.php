@extends('layouts.app')
@section('titulo', 'Editar servicio')
@section('contenido')
<h1 class="h3">Editar servicio</h1>
<form method="post" action="{{ route('admin.servicios.update', $servicio) }}" class="card p-3">
  @csrf @method('PUT')
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="nombre">Nombre</label>
      <input class="form-control" id="nombre" name="nombre" required minlength="2" maxlength="80" value="{{ old('nombre', $servicio->nombre) }}"></div>
    <div class="col-md-3"><label class="form-label" for="precio">Precio (S/)</label>
      <input class="form-control" id="precio" name="precio" type="number" required min="0" max="9999.99" step="0.01" value="{{ old('precio', $servicio->precio) }}"></div>
    <div class="col-md-3"><label class="form-label" for="duracion_min">Duración (min)</label>
      <input class="form-control" id="duracion_min" name="duracion_min" type="number" required min="5" max="480" step="5" value="{{ old('duracion_min', $servicio->duracion_min) }}"></div>
  </div>
  <div class="form-check mt-3"><input class="form-check-input" type="checkbox" id="activo" name="activo" value="1" @checked(old('activo', $servicio->activo))><label class="form-check-label" for="activo">Activo (aparece para reservar)</label></div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Guardar cambios</button>
    <a class="btn btn-outline-secondary" href="{{ route('admin.servicios.index') }}">Cancelar</a>
  </div>
</form>
@endsection
