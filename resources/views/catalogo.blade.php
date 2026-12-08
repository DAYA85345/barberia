@extends('layouts.app')
@section('titulo', 'Reserva tu cita')
@section('contenido')
<div class="row g-4 align-items-stretch">
  <div class="col-lg-7">
    <section class="hero h-100 mb-0">
      <span class="insignia">Barbería · Huancayo</span>
      <h1>Tu mejor corte, <span>sin esperas</span></h1>
      <p class="lead">Elige tu servicio, tu barbero y el horario que prefieras. Reserva en menos de un minuto y sin crear una cuenta.</p>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-primary btn-lg px-4" href="{{ route('reservar') }}">Reservar ahora</a>
        <a class="btn btn-outline-primary btn-lg px-4" href="{{ route('consulta') }}">Consultar mi cita</a>
      </div>
      <div class="pasos">
        <div class="paso"><b>1</b> Elige servicio y barbero</div>
        <div class="paso"><b>2</b> Selecciona tu hora</div>
        <div class="paso"><b>3</b> Recibe tu código</div>
      </div>
    </section>
  </div>

  <div class="col-lg-5" id="servicios">
    <div class="card lista-servicios h-100">
      <div class="p-4 pb-2"><h2 class="h4 mb-0">Servicios</h2><p class="small text-secondary mb-0">Toca uno para reservar</p></div>
      @if ($servicios->isEmpty())
        <p class="text-secondary p-4">Aún no hay servicios disponibles.</p>
      @else
        <div class="list-group list-group-flush">
          @foreach ($servicios as $s)
            <a class="fila-servicio" href="{{ route('reservar', ['s' => $s->id]) }}">
              <span><span class="nombre">{{ $s->nombre }}</span><br><span class="duracion">{{ $s->duracion_min }} minutos</span></span>
              <span class="precio">S/ {{ number_format($s->precio, 2) }}</span>
            </a>
          @endforeach
        </div>
      @endif
    </div>
  </div>
</div>

<h2 class="titulo-seccion" id="barberos">Nuestros barberos</h2>
@if ($barberos->isEmpty())
  <p class="text-secondary">Aún no hay barberos disponibles.</p>
@else
  <div class="row g-3">
    @foreach ($barberos as $b)
      <div class="col-md-6 col-lg-4">
        <a class="card tile p-4" href="{{ route('reservar', ['b' => $b->id]) }}">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="avatar">{{ mb_strtoupper(mb_substr($b->nombre, 0, 1)) }}</div>
            <div><div class="fw-semibold">{{ $b->nombre }}</div><div class="small text-secondary">Especialista en todos los servicios</div></div>
            @if (in_array($b->id, $atendiendo, true))<span class="badge-atendiendo ms-auto">Atendiendo</span>@else<span class="badge-libre ms-auto">Disponible</span>@endif
          </div>
          <div>
            @forelse ($resumen[$b->id] as $linea)<span class="chip-dia">{{ $linea }}</span>
            @empty<span class="small text-secondary">Sin horario publicado</span>@endforelse
          </div>
        </a>
      </div>
    @endforeach
  </div>
@endif
@endsection
