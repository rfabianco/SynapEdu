<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckInstitutionSubscription
{
    /**
     * Verifica si la institución del usuario tiene su pago/suscripción activa.
     * Si no ha pagado o venció la fecha fin, se corta el servicio y no tiene acceso a la plataforma.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || $user->isSoftwareOwner()) {
            return $next($request);
        }

        if ($user->institution_id) {
            $institution = $user->institution;

            if (!$institution || !$institution->hasActiveService()) {
                // Permitir únicamente la vista de corte de servicio y peticiones de cierre de sesión
                if (
                    $request->routeIs('institution.suspended') ||
                    $request->is('logout')
                ) {
                    return $next($request);
                }

                // Si es una petición AJAX de Livewire, permitir solo si viene desde la página de servicio suspendido (ej. botón logout)
                if ($request->is('livewire/*')) {
                    $referer = (string) $request->headers->get('referer', '');
                    if (str_contains($referer, 'servicio-suspendido')) {
                        return $next($request);
                    }
                    abort(403, 'El servicio de tu institución se encuentra suspendido.');
                }

                return redirect()->route('institution.suspended');
            }
        }

        return $next($request);
    }
}

