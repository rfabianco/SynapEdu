<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\SetLocaleMiddleware;

// Cambio de idioma global (persistido en sesión + cookie de 1 año + institución/global para que los estudiantes hereden el idioma)
Route::get('/locale/{lang}', function (string $lang) {
    if (!array_key_exists($lang, SetLocaleMiddleware::SUPPORTED_LOCALES)) {
        $lang = 'es';
    }
    session(['app_locale' => $lang]);

    $user = auth()->user();
    if ($user && $user->hasRole(['super_admin', 'admin', 'manager'])) {
        if ($user->institution_id) {
            \App\Models\Institution::where('id', $user->institution_id)->update(['default_locale' => $lang]);
        }
        if ($user->isSoftwareOwner()) {
            \Illuminate\Support\Facades\Cache::forever('app_global_locale', $lang);
            if (!$user->institution_id) {
                \App\Models\Institution::query()->update(['default_locale' => $lang]);
            }
        }
        $user->unsetRelation('institution');
    }

    return redirect()->back()->withCookie(cookie('app_locale', $lang, 60 * 24 * 365));
})->name('locale.switch');

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Vista de corte de servicio por falta de pago / vencimiento de suscripción
Route::view('servicio-suspendido', 'institution-suspended')
    ->middleware(['auth'])
    ->name('institution.suspended');

// Módulo exclusivo del Super Administrador: Gestión de Instituciones, Pagos Mensuales y Cortes
Route::view('admin/institutions', 'admin.institutions')
    ->middleware(['auth', 'super.admin'])
    ->name('admin.institutions');

// Rutas protegidas por control de servicio institucional activo (institution.active)
Route::middleware(['auth', 'institution.active'])->group(function () {
    Route::middleware([\App\Http\Middleware\EnforceExamLockMiddleware::class])->group(function () {
        Route::view('dashboard', 'dashboard')
            ->name('dashboard');

        Route::get('courses/{id}', function ($id) {
            return view('courses.show', ['courseId' => $id]);
        })->name('course.show');

        Route::view('profile', 'profile')
            ->name('profile');

        Route::view('my-reports', 'student.reports')
            ->name('student.reports');

        Route::get('my-reports/{attemptId}/report', function ($attemptId) {
            $user = auth()->user();
            $isStaff = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);
            $attempt = \App\Models\QuizAttempt::with([
                'user',
                'quiz.activity.section.course.institution',
                'quiz.questions',
                'answers',
            ])->where('status', 'finished')->findOrFail($attemptId);

            if (!$isStaff && (int) $attempt->user_id !== (int) $user->id) {
                abort(403);
            }
            if ($isStaff && !$user->isSoftwareOwner()) {
                $instId = $attempt->quiz?->activity?->section?->course?->institution_id ?? $attempt->user?->institution_id;
                if ((int) $instId !== (int) $user->institution_id) {
                    abort(403);
                }
            }

            $course = $attempt->quiz?->activity?->section?->course;
            $institution = $course?->institution ?? $attempt->institution ?? $attempt->user?->institution;

            return view('student.report-print', [
                'attempt'        => $attempt,
                'course'         => $course ?? (object) ['fullname' => $attempt->resolvedCourseName()],
                'institution'    => $institution,
                'quizTitle'      => $attempt->resolvedQuizTitle(),
                'maxPts'         => $attempt->maxPossiblePoints(),
                'percentage'     => $attempt->scorePercentage(),
                'isExcellent'    => $attempt->isExcellentPerformance(90.0),
                'showScore'      => $attempt->resolvedShowScore($isStaff),
                'totalQuestions' => $attempt->resolvedTotalQuestions(),
                'correctCount'   => $attempt->resolvedCorrectCount(),
            ]);
        })->name('student.reports.download');

        Route::get('my-reports/{attemptId}/recognition', function ($attemptId) {
            $user = auth()->user();
            $isStaff = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);
            $attempt = \App\Models\QuizAttempt::with([
                'user',
                'quiz.activity.section.course.institution',
                'quiz.questions',
            ])->where('status', 'finished')->findOrFail($attemptId);

            if (!$isStaff && (int) $attempt->user_id !== (int) $user->id) {
                abort(403);
            }
            if ($isStaff && !$user->isSoftwareOwner()) {
                $instId = $attempt->quiz?->activity?->section?->course?->institution_id ?? $attempt->user?->institution_id;
                if ((int) $instId !== (int) $user->institution_id) {
                    abort(403);
                }
            }
            if (!$attempt->isExcellentPerformance(90.0)) {
                abort(403);
            }
            if (!$isStaff && !$attempt->recognition_download_enabled) {
                abort(403, __('El certificado aún no ha sido habilitado por el administrador.'));
            }

            $course = $attempt->quiz?->activity?->section?->course;
            $institution = $course?->institution ?? $attempt->institution ?? $attempt->user?->institution;

            return view('student.recognition-print', [
                'attempt'     => $attempt,
                'course'      => $course ?? (object) ['fullname' => $attempt->resolvedCourseName()],
                'institution' => $institution,
                'quizTitle'   => $attempt->resolvedQuizTitle(),
                'maxPts'      => $attempt->maxPossiblePoints(),
                'percentage'  => $attempt->scorePercentage(),
            ]);
        })->name('student.reports.recognition');

        Route::get('admin/attempts/{attemptId}/review', function ($attemptId) {
            $user = auth()->user();
            if (!$user || !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
                abort(403);
            }
            $attempt = \App\Models\QuizAttempt::with([
                'user',
                'quiz.activity.section.course.institution',
                'quiz.questions',
                'answers.question',
            ])->findOrFail($attemptId);

            if (!$user->isSoftwareOwner()) {
                $instId = $attempt->quiz?->activity?->section?->course?->institution_id
                    ?? $attempt->institution_id
                    ?? $attempt->user?->institution_id;
                if ((int) $instId !== (int) $user->institution_id) {
                    abort(403);
                }
            }

            return view('admin.attempt-review', [
                'attempt'        => $attempt,
                'answers'        => $attempt->answers,
                'maxPts'         => $attempt->maxPossiblePoints(),
                'percentage'     => $attempt->scorePercentage(),
                'totalQuestions' => $attempt->resolvedTotalQuestions(),
                'correctCount'   => $attempt->resolvedCorrectCount(),
            ]);
        })->name('admin.attempts.review');
    });

    Route::view('admin/categories', 'admin.categories')
        ->name('admin.categories');

    Route::view('admin/courses', 'admin.courses')
        ->name('admin.courses');

    Route::view('admin/users', 'admin.users')
        ->name('admin.users');

    Route::view('admin/quizzes', 'admin.quizzes')
        ->name('admin.quizzes');

    Route::view('admin/quiz-payments', 'admin.quiz-payments')
        ->name('admin.quiz-payments');

    Route::get('quizzes/{id}', function ($id) {
        return view('quizzes.show', ['quizId' => $id]);
    })->name('quiz.show');

    Route::get('assignments/{id}', function ($id) {
        return view('assignments.show', ['assignmentId' => $id]);
    })->name('assignment.show');

    Route::get('forums/{id}', function ($id) {
        return view('forums.show', ['forumId' => $id]);
    })->name('forum.show');
});

require __DIR__.'/auth.php';
