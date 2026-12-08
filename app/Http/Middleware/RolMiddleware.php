<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Permite el paso solo a usuarios activos con uno de los roles indicados. */
class RolMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }
        if (! $user->activo || ! in_array($user->rol, $roles, true)) {
            abort(403, 'No tienes permiso para entrar aquí.');
        }
        return $next($request);
    }
}
