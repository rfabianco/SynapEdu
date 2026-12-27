<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Locked;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseActivity;
use App\Models\ActivityCompletion;
use App\Models\CourseEnrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Forum;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CourseView extends Component
{
    use WithPagination;

    public Course $course;
    public string $activeTab = 'course'; // course, participants, grades, settings

    #[Locked]
    public bool $isEditing = false; // Modo edición al estilo Moodle

    // Modal Añadir Sección
    public bool $showSectionModal = false;
    public string $newSectionTitle = '';
    public string $newSectionSummary = '';

    // Modal Añadir Actividad
    public bool $showActivityModal = false;
    public ?int $selectedSectionId = null;
    public string $activityType = 'quiz'; // quiz, assignment, forum
    public string $activityTitle = '';
    public string $activityDescription = '';
    public string $quizTimeLimit = '30';
    public string $quizAttempts = '1';
    public string $maxScore = '20';
    public string $assignmentDueDate = '';

    // Matricular Uno o Varios Usuarios Rápidamente
    public bool $showEnrollModal = false;
    public ?int $enrollUserId = null;
    public array $selectedUserIds = [];
    public string $enrollSearch = '';
    public string $enrollRole = 'student';

    public function mount($courseId)
    {
        $this->course = Course::with([
            'category',
            'institution',
            'sections.activities.actable',
            'enrollments.user.roles',
        ])->findOrFail($courseId);

        $user = Auth::user();
        $canManage = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);

        // Aislar cursos por institución (ningún usuario de otra institución puede ver cursos ajenos)
        if (!$user->isSoftwareOwner() && $this->course->institution_id !== $user->institution_id) {
            session()->flash('error', '⚠️ Acceso restringido: Este curso pertenece a otra institución.');
            return $this->redirectRoute('dashboard');
        }

        if (!$canManage) {
            $isEnrolled = $this->course->enrollments()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->exists();

            if (!$isEnrolled || !$this->course->is_published) {
                session()->flash('error', '⚠️ Acceso restringido: Solamente puedes ver los cursos en los que te encuentras matriculado.');
                return $this->redirectRoute('dashboard');
            }
        }

        if ($canManage) {
            $firstNonEnrolled = $this->getNonEnrolledUsers()->first();
            if ($firstNonEnrolled) {
                $this->enrollUserId = $firstNonEnrolled->id;
            }
        }
    }

    protected function ensureCanManageCourse(): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            abort(403);
        }
        if (!$user->isSoftwareOwner() && $this->course->institution_id !== $user->institution_id) {
            abort(403);
        }
    }

    public function toggleEditing()
    {
        $this->ensureCanManageCourse();
        $this->isEditing = !$this->isEditing;
    }

    public function toggleCourseVisibility()
    {
        $this->ensureCanManageCourse();
        $this->course->update(['is_published' => !$this->course->is_published]);
        $this->refreshCourse();
        $state = $this->course->is_published ? 'Visible para estudiantes' : 'Oculto para estudiantes';
        session()->flash('status', "👁️ Estado del curso actualizado: {$state}.");
    }

    public function toggleParticipantsVisibility()
    {
        $this->ensureCanManageCourse();
        $this->course->update(['show_participants_to_students' => !$this->course->show_participants_to_students]);
        $this->refreshCourse();
        $state = $this->course->show_participants_to_students ? __('Visible para estudiantes') : __('Oculto para estudiantes');
        session()->flash('status', "👥 " . __('Pestaña Participantes:') . " {$state}.");
    }

    public function toggleGradesVisibility()
    {
        $this->ensureCanManageCourse();
        $this->course->update(['show_grades_to_students' => !$this->course->show_grades_to_students]);
        $this->refreshCourse();
        $state = $this->course->show_grades_to_students ? __('Visible para estudiantes') : __('Oculto para estudiantes');
        session()->flash('status', "📊 " . __('Pestaña Calificaciones:') . " {$state}.");
    }

    public function setTab(string $tab)
    {
        $user = Auth::user();
        $canManage = $user && $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);
        if (!$canManage) {
            if ($tab === 'participants' && !$this->course->show_participants_to_students) {
                $tab = 'course';
            }
            if ($tab === 'grades' && !$this->course->show_grades_to_students) {
                $tab = 'course';
            }
        }
        $this->activeTab = $tab;
    }

    // --- SECCIONES / TEMAS ---
    public function openAddSectionModal()
    {
        $this->ensureCanManageCourse();
        $this->newSectionTitle = 'Tema ' . ($this->course->sections->count() + 1);
        $this->newSectionSummary = '';
        $this->showSectionModal = true;
    }

    public function saveSection()
    {
        $this->ensureCanManageCourse();
        $this->validate([
            'newSectionTitle' => 'required|string|min:2|max:255',
        ]);

        $order = $this->course->sections()->max('order') + 1;

        $this->course->sections()->create([
            'title' => $this->newSectionTitle,
            'summary' => $this->newSectionSummary,
            'order' => $order,
            'is_visible' => true,
        ]);

        $this->showSectionModal = false;
        $this->refreshCourse();
        session()->flash('status', 'Nueva sección agregada con éxito.');
    }

    public function deleteSection(int $sectionId)
    {
        $this->ensureCanManageCourse();
        $section = CourseSection::where('course_id', $this->course->id)->findOrFail($sectionId);
        $section->delete();
        $this->refreshCourse();
        session()->flash('status', 'Sección eliminada.');
    }

    // --- ACTIVIDADES (Cuestionario, Tarea, Foro) ---
    public function openAddActivityModal(int $sectionId)
    {
        $this->ensureCanManageCourse();
        $this->selectedSectionId = $sectionId;
        $this->activityType = 'quiz';
        $this->activityTitle = '';
        $this->activityDescription = '';
        $this->quizTimeLimit = '30';
        $this->quizAttempts = '1';
        $this->maxScore = '20';
        $this->assignmentDueDate = now()->addDays(7)->format('Y-m-d\TH:i');
        $this->showActivityModal = true;
    }

    public function saveActivity()
    {
        $this->ensureCanManageCourse();
        $this->validate([
            'activityTitle' => 'required|string|min:3|max:255',
            'activityType'  => 'required|in:quiz,assignment,forum',
        ]);

        // Cast explícito para evitar errores de tipo con inputs de Livewire
        $timeLimit  = (int) $this->quizTimeLimit;
        $attempts   = (int) $this->quizAttempts;
        $score      = (float) $this->maxScore;
        $title      = trim($this->activityTitle);

        $section = CourseSection::where('course_id', $this->course->id)->findOrFail($this->selectedSectionId);
        $order   = ($section->activities()->max('order') ?? 0) + 1;

        $actable = null;

        try {
            if ($this->activityType === 'quiz') {
                $actable = Quiz::create([
                    'time_limit_minutes' => $timeLimit > 0 ? $timeLimit : 30,
                    'attempts_allowed'   => $attempts > 0 ? $attempts : 1,
                    'max_grade'          => $score > 0 ? $score : 20.00,
                    'shuffle_questions'  => true,
                    'shuffle_answers'    => true,
                    'parts_config'       => [
                        ['number' => 1, 'title' => 'Parte 1', 'description' => 'Conceptos Fundamentales', 'target_questions' => 5],
                        ['number' => 2, 'title' => 'Parte 2', 'description' => 'Aplicación y Análisis', 'target_questions' => 7],
                        ['number' => 3, 'title' => 'Parte 3', 'description' => 'Resolución de Casos', 'target_questions' => 3],
                    ],
                ]);
            } elseif ($this->activityType === 'assignment') {
                $dueDate = $this->assignmentDueDate
                    ? $this->assignmentDueDate
                    : now()->addDays(7)->format('Y-m-d H:i:s');

                $actable = Assignment::create([
                    'due_date'          => $dueDate,
                    'allow_online_text' => true,
                    'allow_file_upload' => true,
                    'max_grade'         => $score > 0 ? $score : 100.00,
                ]);
            } elseif ($this->activityType === 'forum') {
                $actable = Forum::create([
                    'course_id'   => $this->course->id,
                    'name'        => $title,
                    'description' => $this->activityDescription,
                    'type'        => 'general',
                ]);
            }

            $activity = CourseActivity::create([
                'course_section_id' => $section->id,
                'title'             => $title,
                'description'       => $this->activityDescription,
                'type'              => $this->activityType,
                'actable_type'      => $actable ? get_class($actable) : null,
                'actable_id'        => $actable ? $actable->id : null,
                'order'             => $order,
                'max_score'         => $score > 0 ? $score : 20.00,
                'require_completion' => true,
            ]);

            // Registrar en Gradebook si es evaluable
            if (in_array($this->activityType, ['quiz', 'assignment'])) {
                $this->course->gradeItems()->create([
                    'item_name'          => $title,
                    'item_type'          => 'activity',
                    'course_activity_id' => $activity->id,
                    'grademin'           => 0.00,
                    'grademax'           => $score > 0 ? $score : 20.00,
                ]);
            }

            $this->showActivityModal = false;
            $this->refreshCourse();
            session()->flash('status', "✅ Actividad '{$title}' creada correctamente.");

        } catch (\Throwable $e) {
            session()->flash('status', "❌ Error al crear la actividad: " . $e->getMessage());
        }
    }

    public function deleteActivity(int $activityId)
    {
        $this->ensureCanManageCourse();
        $activity = CourseActivity::whereHas('section', fn($q) => $q->where('course_id', $this->course->id))
            ->findOrFail($activityId);
        $activity->delete();
        $this->refreshCourse();
        session()->flash('status', 'Actividad eliminada.');
    }

    // --- MATRICULACIÓN MÚLTIPLE / PARTICIPANTES ---
    public function openEnrollModal()
    {
        $this->ensureCanManageCourse();
        $this->selectedUserIds = [];
        $this->enrollSearch = '';
        $this->enrollRole = 'student';
        $this->showEnrollModal = true;
    }

    public function selectAllNonEnrolled()
    {
        $this->ensureCanManageCourse();
        $this->selectedUserIds = $this->getNonEnrolledUsers()
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();
    }

    public function clearSelectedNonEnrolled()
    {
        $this->ensureCanManageCourse();
        $this->selectedUserIds = [];
    }

    public function enrollUser()
    {
        $this->ensureCanManageCourse();
        $currentUser = Auth::user();
        $ids = array_filter(array_map('intval', $this->selectedUserIds));
        if (empty($ids) && $this->enrollUserId) {
            $ids = [(int) $this->enrollUserId];
        }

        if (empty($ids)) {
            session()->flash('status', '⚠️ Selecciona al menos un estudiante para matricular.');
            return;
        }

        $this->validate([
            'enrollRole' => 'required|in:student,teacher,non_editing_teacher',
        ]);

        // Verificar que los usuarios seleccionados pertenezcan a la misma institución (o no tengan institución aún si es super_admin)
        $validUsersQuery = User::whereIn('id', $ids)
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'super_admin'));

        if (!$currentUser->isSoftwareOwner()) {
            $validUsersQuery->where('institution_id', $currentUser->institution_id);
        }

        $validUserIds = $validUsersQuery->pluck('id')->all();

        $count = 0;
        foreach ($validUserIds as $uid) {
            CourseEnrollment::firstOrCreate([
                'course_id' => $this->course->id,
                'user_id'   => $uid,
            ], [
                'role'        => $this->enrollRole,
                'status'      => 'active',
                'enrolled_at' => now(),
            ]);

            if ($this->course->institution_id && $currentUser->isSoftwareOwner()) {
                User::where('id', $uid)
                    ->whereNull('institution_id')
                    ->update(['institution_id' => $this->course->institution_id]);
            }

            $count++;
        }

        $this->selectedUserIds = [];
        $this->showEnrollModal = false;
        $this->refreshCourse();
        session()->flash('status', "✅ Se matricularon {$count} usuario(s) con éxito en la asignatura.");
    }

    public function unenrollUser(int $enrollmentId)
    {
        $this->ensureCanManageCourse();
        $enrollment = CourseEnrollment::where('course_id', $this->course->id)->findOrFail($enrollmentId);
        $enrollment->delete();
        $this->refreshCourse();
        session()->flash('status', 'Matrícula dada de baja.');
    }

    public function getNonEnrolledUsers()
    {
        $enrolledIds = $this->course->enrollments()->pluck('user_id')->toArray();
        $user = Auth::user();
        $institutionId = $this->course->institution_id ?? $user->institution_id;

        return User::with('institution')
            ->whereNotIn('id', $enrolledIds)
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'super_admin'))
            ->when(!$user->isSoftwareOwner() && $institutionId, function ($q) use ($institutionId) {
                $q->where('institution_id', $institutionId);
            })
            ->when($this->enrollSearch, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->enrollSearch . '%')
                        ->orWhere('username', 'like', '%' . $this->enrollSearch . '%')
                        ->orWhere('document_id', 'like', '%' . $this->enrollSearch . '%')
                        ->orWhere('email', 'like', '%' . $this->enrollSearch . '%');
                });
            })
            ->orderByRaw('CASE WHEN institution_id = ? THEN 0 ELSE 1 END', [$institutionId ?? 0])
            ->orderBy('name')
            ->get();
    }

    public function getEnrolledUsersForModal()
    {
        return $this->course->enrollments()
            ->with('user.roles')
            ->when($this->enrollSearch, function ($q) {
                $q->whereHas('user', function ($sub) {
                    $sub->where('name', 'like', '%' . $this->enrollSearch . '%')
                        ->orWhere('username', 'like', '%' . $this->enrollSearch . '%')
                        ->orWhere('document_id', 'like', '%' . $this->enrollSearch . '%')
                        ->orWhere('email', 'like', '%' . $this->enrollSearch . '%');
                });
            })
            ->get();
    }

    // --- COMPLETION CHECK ---
    public function toggleActivityCompletion(int $activityId)
    {
        $user = Auth::user();
        $activity = CourseActivity::whereHas('section', fn($q) => $q->where('course_id', $this->course->id))
            ->findOrFail($activityId);

        $completion = ActivityCompletion::firstOrNew([
            'course_activity_id' => $activity->id,
            'user_id' => $user->id,
        ]);

        $completion->is_completed = !$completion->is_completed;
        $completion->completed_at = $completion->is_completed ? now() : null;
        $completion->save();
    }

    protected function refreshCourse()
    {
        $this->course = Course::with([
            'category',
            'sections.activities.actable',
            'enrollments.user.roles',
        ])->findOrFail($this->course->id);
    }

    public function render()
    {
        $user = Auth::user();
        $canEdit = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);

        // Completions (1 sola consulta ligera)
        $activityIds = $this->course->sections->flatMap->activities->pluck('id');
        $completions = $activityIds->isNotEmpty()
            ? ActivityCompletion::where('user_id', $user->id)
                ->whereIn('course_activity_id', $activityIds)
                ->pluck('is_completed', 'course_activity_id')
                ->toArray()
            : [];

        $totalActivities = $activityIds->count();
        $completedCount = collect($completions)->filter()->count();
        $progressPercentage = $totalActivities > 0 ? round(($completedCount / $totalActivities) * 100) : 0;

        $students = collect();
        $evaluatableActivities = collect();
        $gradesMatrix = [];

        // Calcular matriz de calificaciones SOLO cuando el usuario abre la pestaña 'grades' (sin N+1 queries)
        if ($this->activeTab === 'grades') {
            $students = $this->course->enrollments
                ->filter(fn($e) => $e->role === 'student' && $e->status === 'active')
                ->map->user
                ->filter();

            if (!$canEdit) {
                $students = $students->filter(fn($stu) => $stu->id === $user->id);
            }

            $evaluatableActivities = $this->course->sections->flatMap->activities->filter(function ($act) {
                return in_array($act->type, ['quiz', 'assignment']);
            });

            $studentIds = $students->pluck('id')->all();
            $quizIds = $evaluatableActivities->where('type', 'quiz')->pluck('actable_id')->filter()->all();
            $assignmentIds = $evaluatableActivities->where('type', 'assignment')->pluck('actable_id')->filter()->all();

            // 1 sola consulta agrupada para todos los quizzes y estudiantes
            $bestQuizScores = (!empty($quizIds) && !empty($studentIds))
                ? QuizAttempt::whereIn('quiz_id', $quizIds)
                    ->whereIn('user_id', $studentIds)
                    ->where('status', 'finished')
                    ->selectRaw('quiz_id, user_id, MAX(total_score) as best_score')
                    ->groupBy('quiz_id', 'user_id')
                    ->get()
                    ->keyBy(fn($r) => $r->quiz_id . '_' . $r->user_id)
                : collect();

            // 1 sola consulta agrupada para todas las tareas y estudiantes
            $assignmentGrades = (!empty($assignmentIds) && !empty($studentIds))
                ? AssignmentSubmission::whereIn('assignment_id', $assignmentIds)
                    ->whereIn('user_id', $studentIds)
                    ->get(['assignment_id', 'user_id', 'grade'])
                    ->keyBy(fn($r) => $r->assignment_id . '_' . $r->user_id)
                : collect();

            foreach ($students as $stu) {
                $studentGrades = [];
                $totalPointsEarned = 0.0;
                $maxPossiblePoints = 0.0;

                foreach ($evaluatableActivities as $act) {
                    $maxPossiblePoints += (float) $act->max_score;
                    $score = null;
                    $lookupKey = $act->actable_id . '_' . $stu->id;

                    if ($act->type === 'quiz' && $act->actable_id) {
                        $row = $bestQuizScores->get($lookupKey);
                        $score = ($row && $row->best_score !== null) ? (float) $row->best_score : null;
                    } elseif ($act->type === 'assignment' && $act->actable_id) {
                        $sub = $assignmentGrades->get($lookupKey);
                        $score = ($sub && $sub->grade !== null) ? (float) $sub->grade : null;
                    }

                    $studentGrades[$act->id] = $score;
                    if ($score !== null) {
                        $totalPointsEarned += $score;
                    }
                }

                $gradesMatrix[$stu->id] = [
                    'user'        => $stu,
                    'scores'      => $studentGrades,
                    'totalEarned' => $totalPointsEarned,
                    'maxPossible' => $maxPossiblePoints,
                    'percentage'  => $maxPossiblePoints > 0 ? round(($totalPointsEarned / $maxPossiblePoints) * 100, 1) : 0,
                ];
            }
        }

        // Paginar participantes SOLO si está en la pestaña 'participants'
        $paginatedEnrollments = $this->activeTab === 'participants'
            ? $this->course->enrollments()->with('user.roles')->paginate(10, pageName: 'participantsPage')
            : null;

        // Consultar listas del modal de matriculación SOLO cuando el modal está abierto
        $nonEnrolledUsers = $this->showEnrollModal ? $this->getNonEnrolledUsers() : collect();
        $enrolledUsersForModal = $this->showEnrollModal ? $this->getEnrolledUsersForModal() : collect();

        return view('livewire.course-view', [
            'completions'           => $completions,
            'totalActivities'       => $totalActivities,
            'completedCount'        => $completedCount,
            'progressPercentage'    => $progressPercentage,
            'students'              => $students,
            'evaluatableActivities' => $evaluatableActivities,
            'gradesMatrix'          => $gradesMatrix,
            'nonEnrolledUsers'      => $nonEnrolledUsers,
            'enrolledUsersForModal' => $enrolledUsersForModal,
            'paginatedEnrollments'  => $paginatedEnrollments,
            'canEdit'               => $canEdit,
        ]);
    }
}
