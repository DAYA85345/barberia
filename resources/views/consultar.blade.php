@extends('layouts.app')
@section('titulo', 'Mi cita')
@section('contenido')
<h1 class="h3">Consulta tu cita</h1>
<form method="post" action="{{ route('consulta.buscar') }}" class="card p-3 mb-4">
  @csrf
  <div class="row g-3 align-items-end">
    <div class="col-md-4">
      <label class="form-label" for="codigo">Código de cita</label>
      <input class="form-control" id="codigo" name="codigo" required minlength="8" maxlength="8" autocomplete="off"
             pattern="[A-Za-z0-9]{8}" title="8 letras y números" value="{{ old('codigo') }}">
    </div>
    <div class="col-md-5">
      <label class="form-label" for="telefono">Teléfono con el que reservaste</label>
      <input class="form-control" id="telefono" name="telefono" type="tel" required maxlength="16"
             pattern="\+?[0-9 \-]{7,16}" title="Solo números (7 a 14 dígitos)" value="{{ old('telefono') }}">
    </div>
    <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Buscar</button></div>
  </div>
</form>

@if ($cita)
  <div class="card p-4">
    <h2 class="h5">Cita {{ $cita->codigo }}</h2>
    <p>
      <strong>{{ $cita->servicio }}</strong> con {{ $cita->barbero }}<br>
      Cliente: {{ $cita->cliente }}<br>
      {{ $cita->fecha }} de {{ $cita->hora_inicio }} a {{ $cita->hora_fin }}<br>
      Precio: S/ {{ number_format($cita->precio_cobrado, 2) }} · Estado: <span class="badge badge-estado-{{ $cita->estado }}">{{ $cita->estado }}</span>
    </p>
    @if (\App\Services\ReservaService::puedeCancelarCliente($cita))
      <form method="post" action="{{ route('consulta.cancelar') }}" onsubmit="return confirm('¿Seguro que quieres cancelar tu cita?')">
        @csrf
        <input type="hidden" name="codigo" value="{{ $cita->codigo }}">
        <input type="hidden" name="telefono" value="{{ $tel }}">
        <button class="btn btn-sm btn-outline-danger" type="submit">Cancelar mi cita</button>
      </form>
    @elseif (in_array($cita->estado, ['pendiente', 'confirmada']))
      <p class="text-secondary mb-0">Ya no se puede cancelar en línea (faltan menos de {{ \App\Services\Reglas::CANCELAR_ANTES_MIN / 60 }} horas). Llama a la barbería.</p>
    @endif
  </div>
@endif
@endsection
