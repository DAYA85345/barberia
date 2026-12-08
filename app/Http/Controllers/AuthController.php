<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;     // intentos fallidos permitidos
    private const BLOQUEO_SEG  = 900;   // 15 minutos

    public function form()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $datos = $request->validate([
            'email'    => ['required', 'email', 'max:120'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $clave = Str::lower($datos['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            $min = (int) ceil(RateLimiter::availableIn($clave) / 60);
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => "Demasiados intentos fallidos. Espera $min minuto(s) e inténtalo de nuevo."]);
        }

        // Solo entran cuentas activas.
        if (Auth::attempt(['email' => $datos['email'], 'password' => $datos['password'], 'activo' => 1])) {
            RateLimiter::clear($clave);
            $request->session()->regenerate();   // evita el robo de sesión
            return redirect()->intended(Auth::user()->esAdmin() ? route('admin.inicio') : route('agenda.index'));
        }

        RateLimiter::hit($clave, self::BLOQUEO_SEG);
        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Correo o contraseña incorrectos.']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('inicio');
    }
}
