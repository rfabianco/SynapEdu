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
