@extends('layouts.app')
@section('titulo', 'Reserva registrada')
@section('contenido')
<h1 class="h3">¡Reserva registrada!</h1>
<div class="card p-4 mb-3">
  <p class="mb-1">Tu código de cita es:</p>
  <p class="codigo">{{ $cita->codigo }}</p>
  <p class="text-secondary">Guárdalo: con este código y tu teléfono puedes consultar o cancelar tu cita en «Mi cita».</p>
  <p class="mb-0">
    <strong>{{ $cita->servicio }}</strong> con {{ $cita->barbero }}<br>
    {{ $cita->fecha }} de {{ $cita->hora_inicio }} a {{ $cita->hora_fin }}<br>
    Precio: S/ {{ number_format($cita->precio_cobrado, 2) }} · Estado: {{ $cita->estado }}
  </p>
</div>
<a class="btn btn-outline-primary" href="{{ route('inicio') }}">Volver al inicio</a>
@endsection
