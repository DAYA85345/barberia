@extends('layouts.app')
@section('titulo', $esAdmin ? 'Agenda del local' : 'Mi agenda')
@section('contenido')
<h1 class="h3">{{ $esAdmin ? 'Agenda del local' : 'Mi agenda' }}</h1>

@if ($sinBarbero)
  <p class="text-secondary">Tu cuenta aún no está vinculada a un barbero activo. Pide al administrador que la revise.</p>
@else
  @php($ayer = date('Y-m-d', strtotime($fecha . ' -1 day')))
  @php($manana = date('Y-m-d', strtotime($fecha . ' +1 day')))
  <form method="get" action="{{ route('agenda.index') }}" class="card p-3 mb-3">
    <div class="row g-3 align-items-end">
      <div class="col-md-3"><label class="form-label" for="f">Día</label>
        <input class="form-control" type="date" id="f" name="f" value="{{ $fecha }}" required></div>
      @if ($esAdmin)
        <div class="col-md-3"><label class="form-label" for="b">Barbero</label>
          <select class="form-select" id="b" name="b">
            <option value="">Todos</option>
            @foreach ($barberos as $b)<option value="{{ $b->id }}" @selected($bid === $b->id)>{{ $b->nombre }}</option>@endforeach
          </select></div>
      @endif
      <div class="col-md-6 d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit">Ver</button>
        <a class="btn btn-outline-secondary" href="{{ route('agenda.index', array_filter(['f' => $ayer, 'b' => $bid])) }}">← Ayer</a>
        <a class="btn btn-outline-secondary" href="{{ route('agenda.index', array_filter(['f' => date('Y-m-d'), 'b' => $bid])) }}">Hoy</a>
        <a class="btn btn-outline-secondary" href="{{ route('agenda.index', array_filter(['f' => $manana, 'b' => $bid])) }}">Mañana →</a>
      </div>
    </div>
  </form>

  @if ($citas->isEmpty())
    <p class="text-secondary">No hay citas para este día.</p>
  @else
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Hora</th><th>Cliente</th><th>Servicio</th>@if ($esAdmin)<th>Barbero</th>@endif<th>Precio</th><th>Estado</th>@if ($esAdmin)<th>Acciones</th>@endif</tr></thead>
        <tbody>
        @foreach ($citas as $c)
          <tr class="{{ $c->estado === 'cancelada' ? 'text-secondary' : '' }}">
            <td><strong>{{ $c->hora_inicio }}</strong> – {{ $c->hora_fin }}</td>
            <td>{{ $c->cliente }}<br><span class="text-secondary small">{{ $c->telefono }}</span></td>
            <td>{{ $c->servicio }}</td>
            @if ($esAdmin)<td>{{ $c->barbero }}</td>@endif
            <td>S/ {{ number_format($c->precio_cobrado, 2) }}</td>
            <td><span class="badge badge-estado-{{ $c->estado }}">{{ $c->estado }}</span></td>
            @if ($esAdmin)<td>
              @foreach (\App\Services\ReservaService::transicionesPosibles($c) as $nuevo)
                <form class="d-inline" method="post" action="{{ route('agenda.estado', $c->id) }}"
                      @if ($nuevo === 'cancelada') onsubmit="return confirm('¿Cancelar esta cita?')" @endif>
                  @csrf
                  <input type="hidden" name="estado" value="{{ $nuevo }}">
                  <input type="hidden" name="f" value="{{ $fecha }}">
                  <button class="btn btn-sm {{ $nuevo === 'cancelada' ? 'btn-outline-danger' : 'btn-outline-primary' }}" type="submit">
                    {{ ['confirmada' => 'Confirmar', 'atendida' => 'Marcar atendida', 'cancelada' => 'Cancelar'][$nuevo] }}
                  </button>
                </form>
              @endforeach
            </td>@endif
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  @endif
@endif
@endsection
