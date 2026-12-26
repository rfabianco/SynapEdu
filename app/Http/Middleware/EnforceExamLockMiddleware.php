<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\QuizAttempt;
use Symfony\Component\HttpFoundation\Response;

class EnforceExamLockMiddleware
{
    /**
     * Si un estudiante con un examen en curso intenta regresar al Área Personal,
     * a un Curso o a su Perfil, el examen se bloquea definitivamente de forma automática
     * y solo podrá ser desbloqueado por un Administrador o Docente.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            $activeAttempts = QuizAttempt::with('quiz.activity')
                ->where('user_id', $user->id)
                ->where('status', 'in_progress')
                ->get();

            foreach ($activeAttempts as $att) {
                $att->update([
                    'status'                   => 'blocked_anticheat',
                    'expelled_count'           => ((int) $att->expelled_count) + 1,
                    'last_expelled_reason'     => __('Regresaste al Área Personal / Aula Virtual mientras el examen estaba en curso.'),
                    'last_expelled_at'         => now(),
                    'pending_expulsion_notice' => true,
                ]);
            }

            if ($activeAttempts->isNotEmpty()) {
                $quizTitle = $activeAttempts->first()->quiz?->activity?->title ?? __('el examen');
                session()->flash(
                    'error',
                    __('🚫 Examen bloqueado: Regresaste al Área Personal / Aula Virtual mientras presentabas «:quiz». Ya no puedes ingresar nuevamente; debes solicitar permiso al Administrador o Docente.', ['quiz' => $quizTitle])
                );
            }
        }

        return $next($request);
    }
}
