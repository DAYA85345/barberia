@extends('layouts.app')
@section('titulo', 'Reservar cita')
@section('contenido')
@php($dias = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'])
<h1 class="h3">Reservar cita</h1>

<div class="card p-3 mb-4">
  <h2 class="h6">1. Servicio, barbero y fecha</h2>
  <form method="get" action="{{ route('reservar') }}" class="row g-3 align-items-end">
    <div class="col-md-5">
      <label class="form-label" for="s">Servicio</label>
      <select class="form-select" id="s" name="s" required>
        <option value="">Elige un servicio…</option>
        @foreach ($servicios as $s)
          <option value="{{ $s->id }}" @selected($sid === $s->id)>{{ $s->nombre }} — S/ {{ number_format($s->precio, 2) }} ({{ $s->duracion_min }} min)</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="b">Barbero</label>
      <select class="form-select" id="b" name="b" required>
        <option value="">Elige un barbero…</option>
        @foreach ($barberos as $b)
          <option value="{{ $b->id }}" @selected($bid === $b->id)>{{ $b->nombre }}@if (in_array($b->id, $atendiendo, true)) (atendiendo ahora)@endif</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label" for="f">Fecha</label>
      <input class="form-control" type="date" id="f" name="f" required value="{{ $fecha }}" min="{{ date('Y-m-d') }}" max="{{ $fechaMax }}">
    </div>
    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Ver horas</button></div>
  </form>
  <p class="text-secondary small mt-2 mb-0">@if ($atendiendo) Los barberos marcados «atendiendo ahora» tienen un cliente en este momento; igual puedes reservar para otra hora. @endif Reservas con al menos {{ \App\Services\Reglas::ANTICIPACION_MIN }} minutos de anticipación y hasta {{ \App\Services\Reglas::DIAS_MAX }} días por adelantado.</p>
</div>

@if ($servicios->isEmpty() || $barberos->isEmpty())
  <p class="text-secondary">Por ahora no hay servicios o barberos disponibles para reservar.</p>
@elseif ($servicio && $barbero && $fecha !== '')
  @if ($errorFecha)
    <div class="alert alert-danger">{{ $errorFecha }}</div>
  @elseif (empty($horas))
    <div class="alert alert-warning">
      No hay horas libres para {{ $barbero->nombre }} el {{ $dias[\App\Services\Reglas::diaSemana($fecha)] }} {{ $fecha }}
      ({{ $servicio->nombre }}, {{ $servicio->duracion_min }} min). Prueba otro día u otro barbero.
    </div>
  @else
    <form method="post" action="{{ route('reservar.store') }}" class="card p-3">
      @csrf
      <input type="hidden" name="servicio_id" value="{{ $servicio->id }}">
      <input type="hidden" name="barbero_id" value="{{ $barbero->id }}">
      <input type="hidden" name="fecha" value="{{ $fecha }}">
      <h2 class="h6">2. Elige tu hora y tus datos</h2>
      <p class="text-secondary">{{ $servicio->nombre }} con {{ $barbero->nombre }}, {{ $dias[\App\Services\Reglas::diaSemana($fecha)] }} {{ $fecha }}.</p>

      <fieldset class="mb-3">
        <legend class="form-label fs-6">Horas disponibles</legend>
        <div class="d-flex flex-wrap gap-2">
          @foreach ($horas as $h)
            <label class="hora-opcion"><input type="radio" name="hora" value="{{ $h }}" required @checked(old('hora') === $h)><span>{{ $h }}</span></label>
          @endforeach
        </div>
      </fieldset>

      <div class="row g-3">
        <div class="col-md-5">
          <label class="form-label" for="nombre">Nombre completo</label>
          <input class="form-control" id="nombre" name="nombre" required minlength="2" maxlength="80" autocomplete="name"
                 pattern="[\p{L}][\p{L}\s.'\-]*" title="Solo letras y espacios" value="{{ old('nombre') }}">
        </div>
        <div class="col-md-3">
          <label class="form-label" for="telefono">Teléfono</label>
          <input class="form-control" id="telefono" name="telefono" type="tel" required maxlength="16" autocomplete="tel"
                 pattern="(\+51)?[ ]?9[0-9 \-]{8,12}" title="Celular peruano de 9 dígitos, empieza con 9" value="{{ old('telefono') }}">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="email">Correo (opcional)</label>
          <input class="form-control" id="email" name="email" type="email" maxlength="120" autocomplete="email" value="{{ old('email') }}">
        </div>
      </div>

      <div class="trampa" aria-hidden="true">
        <label for="sitio_web">No llenar</label>
        <input id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
      </div>

      <div class="mt-3"><button class="btn btn-primary" type="submit">Confirmar reserva</button></div>
    </form>
  @endif
@endif
@endsection
