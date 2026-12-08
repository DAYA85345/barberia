@extends('layouts.app')
@section('titulo', 'Horarios')
@section('contenido')
<h1 class="h3">Horarios de {{ $barbero->nombre }}</h1>
<p><a href="{{ route('admin.barberos.index') }}">← Volver a barberos</a></p>

<form method="post" action="{{ route('admin.barberos.horarios.store', $barbero) }}" class="card p-3 mb-4">
  @csrf
  <h2 class="h6">Agregar bloque de atención</h2>
  <div class="row g-3 align-items-end">
    <div class="col-md-4"><label class="form-label" for="dia_semana">Día</label>
      <select class="form-select" id="dia_semana" name="dia_semana" required>
        @foreach ($dias as $n => $nombre)<option value="{{ $n }}" @selected((int) old('dia_semana') === $n)>{{ $nombre }}</option>@endforeach
      </select></div>
    <div class="col-md-3"><label class="form-label" for="hora_inicio">Desde</label>
      <input class="form-control" id="hora_inicio" name="hora_inicio" type="time" step="900" required value="{{ old('hora_inicio') }}"></div>
    <div class="col-md-3"><label class="form-label" for="hora_fin">Hasta</label>
      <input class="form-control" id="hora_fin" name="hora_fin" type="time" step="900" required value="{{ old('hora_fin') }}"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Agregar</button></div>
  </div>
  <p class="text-secondary small mt-2 mb-0">Horas cada 15 minutos; cada bloque dura al menos 30 minutos y no puede cruzarse con otro del mismo día. Para una pausa (almuerzo) crea dos bloques.</p>
</form>

<div class="table-responsive">
  <table class="table align-middle">
    <thead><tr><th>Día</th><th>Horario</th><th></th></tr></thead>
    <tbody>
    @forelse ($barbero->horarios as $h)
      <tr>
        <td>{{ $dias[$h->dia_semana] }}</td>
        <td>{{ substr($h->hora_inicio, 0, 5) }} – {{ substr($h->hora_fin, 0, 5) }}</td>
        <td class="text-end">
          <form class="d-inline" method="post" action="{{ route('admin.barberos.horarios.destroy', [$barbero, $h]) }}" onsubmit="return confirm('¿Eliminar este bloque?')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="3" class="text-secondary">Este barbero aún no tiene horario; no recibirá reservas.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
