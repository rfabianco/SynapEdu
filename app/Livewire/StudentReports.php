<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\Auth;

class StudentReports extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleRecognition(int $attemptId): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            abort(403);
        }

        $attempt = QuizAttempt::with('quiz.activity.section.course', 'user')->findOrFail($attemptId);

        if (!$user->isSoftwareOwner()) {
            $courseInstId = $attempt->quiz?->activity?->section?->course?->institution_id ?? $attempt->user?->institution_id;
            if ((int) $courseInstId !== (int) $user->institution_id) {
                abort(403);
            }
        }

        $attempt->update([
            'recognition_download_enabled' => !$attempt->recognition_download_enabled,
        ]);

        session()->flash(
            'status',
            $attempt->recognition_download_enabled
                ? __('🏆 Reconocimiento habilitado para descarga del estudiante.')
                : __('🔒 Descarga de reconocimiento deshabilitada.')
        );
    }

    public function render()
    {
        $user = Auth::user();
        $isStaff = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);

        $query = QuizAttempt::with([
            'user',
            'quiz.activity.section.course.institution',
            'quiz.questions',
            'answers',
        ])->where('status', 'finished')->latest('finished_at');

        if (!$isStaff) {
            $query->where('user_id', $user->id);
        } else {
            // En vista de administración/docente mostrar únicamente estudiantes (excluir admins, docentes, managers y super_admin)
            $query->whereHas('user', function ($u) use ($user) {
                $u->whereDoesntHave('roles', fn($r) => $r->whereIn('name', ['super_admin', 'admin', 'teacher', 'manager']));
                if (!$user->isSoftwareOwner()) {
                    $u->where('institution_id', $user->institution_id);
                }
            });
        }

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereHas('user', fn($u) => $u->where('name', 'like', $term)->orWhere('username', 'like', $term))
                  ->orWhereHas('quiz.activity', fn($a) => $a->where('title', 'like', $term))
                  ->orWhere('snapshot_quiz_title', 'like', $term)
                  ->orWhere('snapshot_course_name', 'like', $term);
            });
        }

        return view('livewire.student-reports', [
            'attempts' => $query->paginate(12),
            'isStaff'  => $isStaff,
        ]);
    }
}
