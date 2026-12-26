<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Locked;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ActivityCompletion;
use App\Models\GradeItem;
use App\Models\GradeGrade;
use App\Support\HtmlMediaOptimizer;
use App\Support\InstitutionStorageManager;
use Illuminate\Support\Facades\Auth;

class AssignmentView extends Component
{
    use WithFileUploads;

    public Assignment $assignment;

    #[Locked]
    public bool $canManage = false;

    // Formulario de entrega del estudiante
    public string $onlineText = '';
    public array $uploadedFiles = [];
    public array $existingAttachments = [];

    // Edición de consigna / instrucciones por el docente
    public bool $isEditingPrompt = false;
    public string $editTitle = '';
    public string $editDescription = '';
    public string $editDueDate = '';
    public string $editMaxGrade = '20';
    public bool $editAllowOnlineText = true;
    public bool $editAllowFileUpload = true;
    public string $editVideoUrl = '';
    public $editVideoUpload = null;

    // Calificación por el docente
    #[Locked]
    public ?int $gradingSubmissionId = null;
    public string $gradeScore = '';
    public string $gradeFeedback = '';

    public function mount($assignmentId)
    {
        $this->assignment = Assignment::with(['activity.section.course', 'submissions.user'])
            ->findOrFail($assignmentId);

        $user = Auth::user();
        $this->canManage = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);
        $course = $this->assignment->activity?->section?->course;

        if (!$user->isSoftwareOwner() && $course && $course->institution_id !== $user->institution_id) {
            session()->flash('error', '⚠️ Acceso restringido: Esta tarea pertenece a otra institución.');
            return $this->redirectRoute('dashboard');
        }

        if (!$this->canManage) {
            $isEnrolled = $course && $course->is_published && $course->enrollments()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->exists();

            if (!$isEnrolled) {
                session()->flash('error', '⚠️ Acceso restringido: No estás matriculado en este curso.');
                return $this->redirectRoute('dashboard');
            }
        }

        $mySub = AssignmentSubmission::where('assignment_id', $this->assignment->id)
            ->where('user_id', $user->id)
            ->first();

        if ($mySub) {
            $this->onlineText = $mySub->online_text ?? '';
            $this->existingAttachments = is_array($mySub->attachments) ? $mySub->attachments : [];
        }

        $this->editTitle = $this->assignment->activity?->title ?? 'Tarea';
        $this->editDescription = $this->assignment->activity?->description ?? '';
        $this->editDueDate = $this->assignment->due_date ? $this->assignment->due_date->format('Y-m-d\TH:i') : '';
        $this->editMaxGrade = (string) ($this->assignment->max_grade ?: 20);
        $this->editAllowOnlineText = (bool) $this->assignment->allow_online_text;
        $this->editAllowFileUpload = (bool) $this->assignment->allow_file_upload;
        $this->editVideoUrl = $this->assignment->video_url ?? '';
    }

    public function toggleEditPrompt()
    {
        if (!$this->canManage) {
            abort(403);
        }
        $this->isEditingPrompt = !$this->isEditingPrompt;
    }

    public function savePrompt()
    {
        if (!$this->canManage) {
            abort(403);
        }

        $rules = [
            'editTitle'    => 'required|string|min:3|max:255',
            'editMaxGrade' => 'required|numeric|min:1',
            'editVideoUrl' => 'nullable|string|max:500',
        ];
        if ($this->editVideoUpload) {
            $rules['editVideoUpload'] = 'file|mimes:mp4,webm,ogg|max:51200';
        }
        $this->validate($rules);

        $course = $this->assignment->activity?->section?->course;
        $cleanDesc = HtmlMediaOptimizer::clean(
            $this->editDescription,
            $course?->institution_id
        );

        $videoUrl = trim($this->editVideoUrl) ?: null;
        if ($this->editVideoUpload) {
            $instId = $course?->institution_id ?? Auth::user()?->institution_id;
            $folder = InstitutionStorageManager::baseFolder(null, $instId) . '/videos';
            $stored = $this->editVideoUpload->store($folder, 'public');
            $videoUrl = '/storage/' . $stored;
            $this->editVideoUrl = $videoUrl;
        }

        $this->assignment->update([
            'due_date'          => $this->editDueDate ?: null,
            'max_grade'         => (float) $this->editMaxGrade,
            'allow_online_text' => $this->editAllowOnlineText,
            'allow_file_upload' => $this->editAllowFileUpload,
            'video_url'         => $videoUrl,
        ]);

        $this->editVideoUpload = null;

        if ($this->assignment->activity) {
            $this->assignment->activity->update([
                'title'       => trim($this->editTitle),
                'description' => $cleanDesc,
                'due_date'    => $this->editDueDate ?: null,
                'max_score'   => (float) $this->editMaxGrade,
            ]);

            GradeItem::where('course_activity_id', $this->assignment->activity->id)->update([
                'item_name' => trim($this->editTitle),
                'grademax'  => (float) $this->editMaxGrade,
            ]);
        }

        $this->assignment->refresh();
        $this->isEditingPrompt = false;
        session()->flash('status', '✅ Contenido y configuración de la tarea actualizados.');
    }

    public function submitAssignment()
    {
        $user = Auth::user();
        $course = $this->assignment->activity?->section?->course;

        if ($this->assignment->cutoff_date && now()->gt($this->assignment->cutoff_date)) {
            session()->flash('error', '🔒 La fecha límite de entrega ha cerrado.');
            return;
        }

        $rules = [];
        if (!empty($this->uploadedFiles)) {
            $rules['uploadedFiles.*'] = 'file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,jpg,jpeg,png,webp|max:20480';
        }
        if (!empty($rules)) {
            $this->validate($rules);
        }

        $cleanText = HtmlMediaOptimizer::clean($this->onlineText, $course?->institution_id);
        $attachments = $this->existingAttachments;

        if (!empty($this->uploadedFiles)) {
            $instId = $course?->institution_id ?? $user->institution_id;
            $folder = InstitutionStorageManager::baseFolder(null, $instId) . '/assignments';
            foreach ($this->uploadedFiles as $file) {
                $stored = $file->store($folder, 'public');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'url'  => '/storage/' . $stored,
                    'size' => $file->getSize(),
                ];
            }
        }

        if (trim(strip_tags((string) $cleanText)) === '' && empty($attachments)) {
            $this->addError('onlineText', 'Debes escribir una respuesta o adjuntar al menos un archivo para enviar la tarea.');
            return;
        }

        AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $this->assignment->id,
                'user_id'       => $user->id,
            ],
            [
                'status'       => 'submitted',
                'online_text'  => $cleanText,
                'attachments'  => array_values($attachments),
                'submitted_at' => now(),
            ]
        );

        if ($this->assignment->activity) {
            ActivityCompletion::updateOrCreate(
                [
                    'course_activity_id' => $this->assignment->activity->id,
                    'user_id'            => $user->id,
                ],
                [
                    'is_completed' => true,
                    'completed_at' => now(),
                ]
            );
        }

        $this->existingAttachments = array_values($attachments);
        $this->uploadedFiles = [];
        session()->flash('status', '✅ ¡Tu tarea fue enviada correctamente!');
    }

    public function removeAttachment(int $idx)
    {
        if (isset($this->existingAttachments[$idx])) {
            unset($this->existingAttachments[$idx]);
            $this->existingAttachments = array_values($this->existingAttachments);
        }
    }

    public function openGrading(int $submissionId)
    {
        if (!$this->canManage) {
            abort(403);
        }
        $sub = AssignmentSubmission::where('assignment_id', $this->assignment->id)->findOrFail($submissionId);
        $this->gradingSubmissionId = $sub->id;
        $this->gradeScore = (string) ($sub->grade ?? '');
        $this->gradeFeedback = $sub->feedback ?? '';
    }

    public function saveGrade()
    {
        if (!$this->canManage || !$this->gradingSubmissionId) {
            abort(403);
        }

        $max = (float) ($this->assignment->max_grade ?: 100);
        $this->validate([
            'gradeScore' => "required|numeric|min:0|max:{$max}",
        ]);

        $sub = AssignmentSubmission::where('assignment_id', $this->assignment->id)->findOrFail($this->gradingSubmissionId);
        $sub->update([
            'status'    => 'graded',
            'grade'     => (float) $this->gradeScore,
            'feedback'  => $this->gradeFeedback,
            'graded_by' => Auth::id(),
            'graded_at' => now(),
        ]);

        if ($this->assignment->activity) {
            $gradeItem = GradeItem::where('course_activity_id', $this->assignment->activity->id)->first();
            if ($gradeItem) {
                GradeGrade::updateOrCreate(
                    [
                        'grade_item_id' => $gradeItem->id,
                        'user_id'       => $sub->user_id,
                    ],
                    [
                        'final_grade' => (float) $this->gradeScore,
                        'feedback'    => $this->gradeFeedback,
                        'graded_by'   => Auth::id(),
                    ]
                );
            }
        }

        $this->gradingSubmissionId = null;
        session()->flash('status', '✅ Calificación guardada y sincronizada con el Libro de Calificaciones.');
    }

    public function render()
    {
        $mySubmission = AssignmentSubmission::where('assignment_id', $this->assignment->id)
            ->where('user_id', Auth::id())
            ->first();

        $allSubmissions = $this->canManage
            ? AssignmentSubmission::with('user')
                ->where('assignment_id', $this->assignment->id)
                ->latest('submitted_at')
                ->get()
            : collect();

        return view('livewire.assignment-view', [
            'course'         => $this->assignment->activity?->section?->course,
            'activity'       => $this->assignment->activity,
            'mySubmission'   => $mySubmission,
            'allSubmissions' => $allSubmissions,
        ]);
    }
}
