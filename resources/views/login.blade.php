@extends('layouts.app')
@section('titulo', 'Acceso del personal')
@section('contenido')
<div class="row justify-content-center">
  <div class="col-md-5 col-lg-4">
    <div class="card p-4">
      <h2 class="h4 mb-3">Acceso del personal</h2>
      <form method="post" action="{{ route('login.post') }}">
        @csrf
        <div class="mb-3">
          <label class="form-label" for="email">Correo</label>
          <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="120" autocomplete="username" autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label" for="password">Contraseña</label>
          <input class="form-control" type="password" id="password" name="password" required maxlength="255" autocomplete="current-password">
        </div>
        <button class="btn btn-primary w-100" type="submit">Ingresar</button>
      </form>
      <p class="text-secondary small mt-3 mb-0">Después de 5 intentos fallidos la cuenta se bloquea 15 minutos.</p>
    </div>
  </div>
</div>
@endsection
