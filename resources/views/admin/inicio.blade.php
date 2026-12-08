@extends('layouts.app')
@section('titulo', 'Panel del administrador')
@section('contenido')
<h1 class="h3 mb-1">Bienvenida, {{ auth()->user()->name }}</h1>
<p class="text-secondary mb-4">Elige un módulo para empezar.</p>
<div class="row g-3">
  <div class="col-sm-6 col-xl-3"><a class="card tile p-4" href="{{ route('agenda.index') }}"><h2 class="h5">Agenda</h2><p class="mb-0 small text-secondary">Todas las citas del local y su estado.</p></a></div>
  <div class="col-sm-6 col-xl-3"><a class="card tile p-4" href="{{ route('admin.servicios.index') }}"><h2 class="h5">Servicios</h2><p class="mb-0 small text-secondary">Precios y duración de cada servicio.</p></a></div>
  <div class="col-sm-6 col-xl-3"><a class="card tile p-4" href="{{ route('admin.barberos.index') }}"><h2 class="h5">Barberos</h2><p class="mb-0 small text-secondary">Cuentas y horarios de atención.</p></a></div>
  <div class="col-sm-6 col-xl-3"><a class="card tile p-4" href="{{ route('admin.reportes') }}"><h2 class="h5">Reportes</h2><p class="mb-0 small text-secondary">Ingresos y atenciones por período.</p></a></div>
</div>
@endsection
