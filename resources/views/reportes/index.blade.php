@extends('layouts.app')
@section('titulo', 'Reportes')
@section('contenido')
<h1 class="h3">Reportes</h1>
@if ($error)<div class="alert alert-warning">{{ $error }} Se muestra el mes actual.</div>@endif

<form method="get" action="{{ route('admin.reportes') }}" class="card p-3 mb-4">
  <div class="row g-3 align-items-end">
    <div class="col-md-3"><label class="form-label" for="desde">Desde</label><input class="form-control" type="date" id="desde" name="desde" required value="{{ $desde }}"></div>
    <div class="col-md-3"><label class="form-label" for="hasta">Hasta</label><input class="form-control" type="date" id="hasta" name="hasta" required value="{{ $hasta }}"></div>
    <div class="col-md-3"><button class="btn btn-primary" type="submit">Ver reporte</button></div>
  </div>
</form>

<div class="row g-3 mb-2">
  <div class="col-6 col-lg-3"><div class="card p-3"><h2 class="h6 text-secondary">Citas registradas</h2><p class="cifra mb-0">{{ $r['total'] }}</p></div></div>
  <div class="col-6 col-lg-3"><div class="card p-3"><h2 class="h6 text-secondary">Atendidas</h2><p class="cifra mb-0">{{ $r['estados']['atendida'] }}</p></div></div>
  <div class="col-6 col-lg-3"><div class="card p-3"><h2 class="h6 text-secondary">Canceladas</h2><p class="cifra mb-0">{{ $r['estados']['cancelada'] }}</p></div></div>
  <div class="col-6 col-lg-3"><div class="card p-3"><h2 class="h6 text-secondary">Ingresos (atendidas)</h2><p class="cifra mb-0">S/ {{ number_format($r['ingresos'], 2) }}</p></div></div>
</div>
<p class="text-secondary small">Pendientes: {{ $r['estados']['pendiente'] }} · Confirmadas: {{ $r['estados']['confirmada'] }}. Los ingresos cuentan solo las citas atendidas, con el precio vigente al reservar.</p>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card p-3"><h2 class="h6">Por barbero</h2>
      @if ($r['barberos']->isEmpty())<p class="text-secondary mb-0">Sin atenciones en este período.</p>
      @else
        <table class="table mb-0"><thead><tr><th>Barbero</th><th>Atendidas</th><th>Ingresos</th></tr></thead><tbody>
        @foreach ($r['barberos'] as $b)<tr><td>{{ $b->nombre }}</td><td>{{ $b->atendidas }}</td><td>S/ {{ number_format($b->ingresos, 2) }}</td></tr>@endforeach
        </tbody></table>
      @endif
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card p-3"><h2 class="h6">Por servicio</h2>
      @if ($r['servicios']->isEmpty())<p class="text-secondary mb-0">Sin atenciones en este período.</p>
      @else
        <table class="table mb-0"><thead><tr><th>Servicio</th><th>Atendidas</th><th>Ingresos</th></tr></thead><tbody>
        @foreach ($r['servicios'] as $s)<tr><td>{{ $s->nombre }}</td><td>{{ $s->atendidas }}</td><td>S/ {{ number_format($s->ingresos, 2) }}</td></tr>@endforeach
        </tbody></table>
      @endif
    </div>
  </div>
</div>
@endsection
