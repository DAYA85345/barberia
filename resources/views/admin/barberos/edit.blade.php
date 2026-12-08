@extends('layouts.app')
@section('titulo', 'Editar barbero')
@section('contenido')
<h1 class="h3">Editar barbero</h1>
<form method="post" action="{{ route('admin.barberos.update', $barbero) }}" class="card p-3">
  @csrf @method('PUT')
  <div class="row g-3">
    <div class="col-md-5"><label class="form-label" for="nombre">Nombre completo</label>
      <input class="form-control" id="nombre" name="nombre" required minlength="2" maxlength="80" value="{{ old('nombre', $barbero->nombre) }}"></div>
    <div class="col-md-3"><label class="form-label" for="telefono">Teléfono</label>
      <input class="form-control" id="telefono" name="telefono" type="tel" maxlength="15" pattern="[0-9+ ]{7,15}" value="{{ old('telefono', $barbero->telefono) }}"></div>
    <div class="col-md-4"><label class="form-label" for="email">Correo de acceso</label>
      <input class="form-control" id="email" name="email" type="email" maxlength="120" value="{{ old('email', $barbero->user?->email) }}"></div>
    <div class="col-md-6"><label class="form-label" for="password">Nueva contraseña (déjala vacía para no cambiarla)</label>
      <input class="form-control" id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password"></div>
  </div>
  <div class="form-check mt-3"><input class="form-check-input" type="checkbox" id="activo" name="activo" value="1" @checked(old('activo', $barbero->activo))><label class="form-check-label" for="activo">Activo (puede iniciar sesión y recibir reservas)</label></div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Guardar cambios</button>
    <a class="btn btn-outline-secondary" href="{{ route('admin.barberos.index') }}">Cancelar</a>
  </div>
</form>
@endsection
