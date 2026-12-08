<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('titulo', 'Barbería') · Barbería</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="{{ asset('css/barberia.css') }}?v=6" rel="stylesheet">
</head>
<body>

@auth
  {{-- ===== PERSONAL: menú lateral negro ===== --}}
  <div class="panel">
    <aside class="lateral" id="lateral">
      <a class="marca" href="{{ route('inicio') }}">Barbería</a>
      <div class="grupo">Gestión</div>
      @if (auth()->user()->esAdmin())
        <a class="item {{ request()->routeIs('admin.inicio') ? 'activo' : '' }}" href="{{ route('admin.inicio') }}">Panel</a>
        <a class="item {{ request()->routeIs('agenda*') ? 'activo' : '' }}" href="{{ route('agenda.index') }}">Agenda</a>
        <a class="item {{ request()->routeIs('admin.servicios*') ? 'activo' : '' }}" href="{{ route('admin.servicios.index') }}">Servicios</a>
        <a class="item {{ request()->routeIs('admin.barberos*') ? 'activo' : '' }}" href="{{ route('admin.barberos.index') }}">Barberos</a>
        <a class="item {{ request()->routeIs('admin.reportes') ? 'activo' : '' }}" href="{{ route('admin.reportes') }}">Reportes</a>
      @else
        <a class="item {{ request()->routeIs('agenda*') ? 'activo' : '' }}" href="{{ route('agenda.index') }}">Mi agenda</a>
      @endif
      <div class="grupo">Sitio público</div>
      <a class="item" href="{{ route('inicio') }}">Inicio</a>
      <a class="item" href="{{ route('reservar') }}">Nueva reserva</a>
      <div class="usuario">
        <b>{{ auth()->user()->name }}</b>
        <span class="text-capitalize">{{ auth()->user()->rol }}</span>
        <form method="post" action="{{ route('logout') }}" class="mt-2">@csrf
          <button class="btn btn-sm btn-outline-primary w-100" type="submit">Cerrar sesión</button>
        </form>
      </div>
    </aside>
    <div class="contenido-panel">
      <div class="cabecera-panel">
        <button class="btn btn-sm btn-outline-secondary btn-menu" type="button" onclick="document.getElementById('lateral').classList.toggle('abierto')">☰ Menú</button>
        <strong class="text-secondary d-none d-lg-block">@yield('titulo', 'Panel')</strong>
        <span class="small text-secondary">{{ now()->locale('es')->translatedFormat('l j \d\e F') }}</span>
      </div>
      <main class="p-3 p-lg-4">
        @include('layouts.mensajes')
        @yield('contenido')
      </main>
    </div>
  </div>
@else
  {{-- ===== PÚBLICO: barra superior negra ===== --}}
  <nav class="navbar navbar-expand-lg barra">
    <div class="container">
      <a class="marca" href="{{ route('inicio') }}">Barbería</a>
      @unless (request()->routeIs('inicio'))
        {{-- En las demás páginas se muestra cómo volver; en el inicio ya están los botones de la portada --}}
        <ul class="navbar-nav flex-row gap-3 ms-4 me-auto">
          <li class="nav-item"><a class="nav-link" href="{{ route('inicio') }}">Inicio</a></li>
          <li class="nav-item"><a class="nav-link {{ request()->routeIs('reservar*') ? 'active' : '' }}" href="{{ route('reservar') }}">Reservar</a></li>
          <li class="nav-item"><a class="nav-link {{ request()->routeIs('consulta*') ? 'active' : '' }}" href="{{ route('consulta') }}">Mi cita</a></li>
        </ul>
      @endunless
      <a class="btn btn-sm btn-outline-primary ms-auto" href="{{ route('login') }}">Acceso personal</a>
    </div>
  </nav>
  <main class="container py-4">
    @include('layouts.mensajes')
    @yield('contenido')
  </main>
  <footer class="pie">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
      <span>Barbería · Sistema de agendamiento de citas</span><span>Huancayo, Perú</span>
    </div>
  </footer>
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
