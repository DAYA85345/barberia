@extends('layouts.app')
@section('titulo', 'Barberos')
@section('contenido')
<h1 class="h3">Barberos</h1>

<form method="post" action="{{ route('admin.barberos.store') }}" class="card p-3 mb-4">
  @csrf
  <h2 class="h6">Nuevo barbero (se crea también su cuenta de acceso)</h2>
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label" for="nombre">Nombre completo</label>
      <input class="form-control" id="nombre" name="nombre" required minlength="2" maxlength="80" value="{{ old('nombre') }}"></div>
    <div class="col-md-3"><label class="form-label" for="telefono">Teléfono (opcional)</label>
      <input class="form-control" id="telefono" name="telefono" type="tel" maxlength="15" pattern="[0-9+ ]{7,15}" value="{{ old('telefono') }}"></div>
    <div class="col-md-5"><label class="form-label" for="email">Correo (para iniciar sesión)</label>
      <input class="form-control" id="email" name="email" type="email" required maxlength="120" value="{{ old('email') }}"></div>
    <div class="col-md-5"><label class="form-label" for="password">Contraseña</label>
      <input class="form-control" id="password" name="password" type="password" required minlength="10" maxlength="72" autocomplete="new-password"></div>
    <div class="col-md-7 d-flex align-items-end"><span class="text-secondary small">Mínimo 10 caracteres, con letras y números.</span></div>
  </div>
  <div class="mt-3"><button class="btn btn-primary" type="submit">Crear barbero</button></div>
</form>

<div class="table-responsive">
  <table class="table align-middle">
    <thead><tr><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @forelse ($barberos as $b)
      <tr class="{{ $b->activo ? '' : 'text-secondary' }}">
        <td>{{ $b->nombre }}</td>
        <td>{{ $b->user?->email ?? '—' }}</td>
        <td>{{ $b->telefono ?? '—' }}</td>
        <td>{{ $b->activo ? 'Activo' : 'Inactivo' }}</td>
        <td class="text-end">
          <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.barberos.horarios', $b) }}">Horarios</a>
          <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.barberos.edit', $b) }}">Editar</a>
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="text-secondary">Aún no hay barberos.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
