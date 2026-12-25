<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /**
     * Garantiza que ÚNICAMENTE el Super Administrador tenga acceso al módulo de
     * Gestión de Instituciones, Colegios y Universidades.
     * Ningún administrador de institución (admin/manager), docente ni estudiante puede acceder.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || !$user->isSoftwareOwner()) {
            session()->flash('error', '⚠️ Acceso denegado: El módulo de Gestión de Instituciones es exclusivo del Super Administrador.');
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}

