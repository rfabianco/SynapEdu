<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\Locked;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Support\InstitutionStorageManager;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class CourseManager extends Component
{
    use WithPagination, WithFileUploads;

    public $categories;

    // Formulario de creación / edición de curso
    public bool $showCreateModal = false;
    #[Locked]
    public ?int $editingCourseId = null;
    public ?string $existingCoverImage = null;
    public string $fullname = '';
    public string $shortname = '';
    public string $summary = '';
    public ?int $category_id = null;
    public string $format = 'topics';
    public ?string $start_date = null;
    public ?string $end_date = null;
    public string $enrollment_key = '';
    public bool $is_published = true;
    public $courseIconUpload = null;
    public string $coverMediaType = 'image';
    public string $coverMediaUrl = '';
    public bool $removeCoverImage = false;
    public string $cover_fit = 'contain';
    public string $cover_height = '240px';
    public string $cover_width = '100%';

    // Formulario de creación rápida de categoría
    public bool $showCategoryModal = false;
    public string $newCategoryName = '';
    public string $newCategoryDescription = '';

    protected $rules = [
        'fullname' => 'required|min:3|max:255',
        'shortname' => 'required|min:2|max:50|unique:courses,shortname',
        'category_id' => 'required|exists:course_categories,id',
        'format' => 'required|in:topics,weeks',
    ];

    protected function ensureStaff(): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            abort(403);
        }
    }

    public function mount()
    {
        if (!Auth::user()->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            session()->flash('error', '⚠️ No tienes permisos para acceder a la gestión de cursos.');
            return $this->redirectRoute('dashboard');
        }
        $this->loadData();
    }

    public function loadData()
    {
        $user = Auth::user();

        $this->categories = CourseCategory::withCount('courses')
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->where('institution_id', $user->institution_id);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($this->categories->isNotEmpty() && !$this->category_id) {
            $this->category_id = $this->categories->first()->id;
        }
    }

    public function openCreateModal()
    {
        $this->reset(['editingCourseId', 'existingCoverImage', 'fullname', 'shortname', 'summary', 'enrollment_key', 'courseIconUpload', 'coverMediaUrl']);
        $this->format = 'topics';
        $this->is_published = true;
        $this->coverMediaType = 'image';
        $this->removeCoverImage = false;
        $this->cover_fit = 'contain';
        $this->cover_height = '240px';
        $this->cover_width = '100%';
        $this->showCreateModal = true;
    }

    public function openEditModal(int $courseId)
    {
        $this->ensureStaff();
        $user = Auth::user();
        $course = Course::when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
            ->findOrFail($courseId);

        $this->editingCourseId = $course->id;
        $this->existingCoverImage = $course->cover_image;
        $this->fullname = $course->fullname;
        $this->shortname = $course->shortname;
        $this->summary = $course->summary ?? '';
        $this->category_id = $course->category_id;
        $this->format = $course->format ?: 'topics';
        $this->enrollment_key = $course->enrollment_key ?? '';
        $this->is_published = (bool) $course->is_published;
        $this->cover_fit = in_array($course->cover_fit, ['contain', 'cover'], true) ? $course->cover_fit : 'contain';
        $this->cover_height = $course->cover_height ?: '240px';
        $this->cover_width = $course->cover_width ?: '100%';
        $this->coverMediaUrl = ($course->cover_image && preg_match('/^https?:\/\//i', $course->cover_image)) ? $course->cover_image : '';
        if ($this->coverMediaUrl !== '') {
            if (\App\Support\HtmlMediaOptimizer::resolveVideoEmbed($this->coverMediaUrl)) {
                $this->coverMediaType = 'video';
            } elseif (preg_match('/\.gif(\?|$)/i', $this->coverMediaUrl)) {
                $this->coverMediaType = 'gif';
            } else {
                $this->coverMediaType = 'image';
            }
        } else {
            $this->coverMediaType = 'image';
        }
        $this->courseIconUpload = null;
        $this->removeCoverImage = false;
        $this->resetErrorBag();
        $this->showCreateModal = true;
    }

    public function removeCourseCover()
    {
        $this->courseIconUpload = null;
        $this->coverMediaUrl = '';
        $this->existingCoverImage = null;
        $this->removeCoverImage = true;
    }

    public function toggleVisibility(int $courseId)
    {
        $this->ensureStaff();
        $user = Auth::user();
        $course = Course::when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
            ->findOrFail($courseId);

        $course->update(['is_published' => !$course->is_published]);
        $state = $course->is_published ? 'Visible para estudiantes' : 'Oculto para estudiantes';
        $this->loadData();
        session()->flash('success', "👁️ Curso «{$course->fullname}»: {$state}.");
    }

    public function openCategoryModal()
    {
        $this->reset(['newCategoryName', 'newCategoryDescription']);
        $this->showCategoryModal = true;
    }

    public function createCategory()
    {
        $this->ensureStaff();
        $this->validate([
            'newCategoryName' => 'required|string|min:2|max:255',
        ]);

        $user = Auth::user();
        $slugBase = Str::slug($this->newCategoryName);
        $slug = $slugBase;
        $counter = 1;
        while (CourseCategory::where('slug', $slug)->exists()) {
            $slug = $slugBase . '-' . $counter++;
        }

        $category = CourseCategory::create([
            'institution_id' => $user->institution_id,
            'name' => trim($this->newCategoryName),
            'slug' => $slug,
            'description' => $this->newCategoryDescription,
            'sort_order' => ($this->categories->max('sort_order') ?? 0) + 1,
        ]);

        $this->showCategoryModal = false;
        $this->loadData();
        $this->category_id = $category->id;
        session()->flash('success', "✅ Categoría '{$category->name}' creada exitosamente.");
    }

    public function createCourse()
    {
        $this->ensureStaff();
        $user = Auth::user();

        $shortnameRule = $this->editingCourseId
            ? 'required|min:2|max:50|unique:courses,shortname,' . $this->editingCourseId
            : 'required|min:2|max:50|unique:courses,shortname';

        $rules = [
            'fullname'    => 'required|min:3|max:255',
            'shortname'   => $shortnameRule,
            'category_id' => 'required|exists:course_categories,id',
            'format'      => 'required|in:topics,weeks',
        ];
        if ($this->courseIconUpload) {
            $rules['courseIconUpload'] = 'file|mimes:jpg,jpeg,png,gif,webp|max:10240';
        }
        $this->validate($rules);

        $category = CourseCategory::when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
            ->findOrFail($this->category_id);
        $institutionId = $user->institution_id ?? $category->institution_id;

        if ($this->courseIconUpload) {
            $this->validate([
                'courseIconUpload' => 'file|mimes:jpg,jpeg,png,gif,webp,mp4,webm,ogg|max:51200',
            ], [
                'courseIconUpload.mimes' => __('El archivo debe ser imagen (JPG, PNG, GIF, WEBP) o video (MP4, WEBM, OGG).'),
                'courseIconUpload.max'   => __('El archivo no puede superar los 50 MB.'),
            ]);
        }
        if (trim($this->coverMediaUrl) !== '') {
            $this->validate([
                'coverMediaUrl' => 'url|max:2000',
            ], [
                'coverMediaUrl.url' => __('Ingresa un enlace válido que comience con https:// o http://.'),
                'coverMediaUrl.max' => __('El enlace es demasiado largo (máximo 2000 caracteres). Usa el enlace directo de la imagen o video.'),
            ]);
        }

        if ($this->editingCourseId) {
            $course = Course::when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
                ->findOrFail($this->editingCourseId);

            $coverImagePath = $this->removeCoverImage ? null : $course->cover_image;
            if ($this->courseIconUpload) {
                $coursesFolder = InstitutionStorageManager::baseFolder(null, $course->institution_id ?? $institutionId) . '/courses';
                $stored = $this->courseIconUpload->store($coursesFolder, 'public');
                $coverImagePath = '/storage/' . $stored;
            } elseif (trim($this->coverMediaUrl) !== '') {
                $coverImagePath = trim($this->coverMediaUrl);
            }

            $course->update([
                'fullname'       => $this->fullname,
                'shortname'      => strtoupper($this->shortname),
                'category_id'    => $this->category_id,
                'summary'        => $this->summary,
                'cover_image'    => $coverImagePath,
                'cover_fit'      => in_array($this->cover_fit, ['contain', 'cover'], true) ? $this->cover_fit : 'contain',
                'cover_height'   => preg_match('/^(auto|\d{2,4}(px|%|vh))$/i', trim($this->cover_height)) ? trim($this->cover_height) : '240px',
                'cover_width'    => preg_match('/^(auto|\d{2,4}(px|%|vw))$/i', trim($this->cover_width)) ? trim($this->cover_width) : '100%',
                'format'         => $this->format,
                'enrollment_key' => $this->enrollment_key ?: null,
                'is_published'   => $this->is_published,
            ]);

            $this->reset(['editingCourseId', 'existingCoverImage', 'courseIconUpload', 'coverMediaUrl']);
            $this->showCreateModal = false;
            $this->loadData();
            session()->flash('success', "✅ Curso '{$course->fullname}' actualizado exitosamente.");
            return;
        }

        $coverImagePath = null;
        if ($this->courseIconUpload) {
            $coursesFolder = InstitutionStorageManager::baseFolder(null, $institutionId) . '/courses';
            $stored = $this->courseIconUpload->store($coursesFolder, 'public');
            $coverImagePath = '/storage/' . $stored;
        } elseif (trim($this->coverMediaUrl) !== '') {
            $coverImagePath = trim($this->coverMediaUrl);
        }

        $course = Course::create([
            'institution_id' => $institutionId,
            'fullname' => $this->fullname,
            'shortname' => strtoupper($this->shortname),
            'slug' => Str::slug($this->fullname) . '-' . Str::random(5),
            'category_id' => $this->category_id,
            'summary' => $this->summary,
            'cover_image' => $coverImagePath,
            'cover_fit' => in_array($this->cover_fit, ['contain', 'cover'], true) ? $this->cover_fit : 'contain',
            'cover_height' => preg_match('/^(auto|\d{2,4}(px|%|vh))$/i', trim($this->cover_height)) ? trim($this->cover_height) : '240px',
            'cover_width' => preg_match('/^(auto|\d{2,4}(px|%|vw))$/i', trim($this->cover_width)) ? trim($this->cover_width) : '100%',
            'format' => $this->format,
            'start_date' => $this->start_date ? $this->start_date : now(),
            'end_date' => $this->end_date ? $this->end_date : null,
            'enrollment_key' => $this->enrollment_key ?: null,
            'is_published' => $this->is_published,
        ]);

        $course->sections()->create([
            'title' => 'General / Presentación',
            'summary' => 'Bienvenida e información general del curso.',
            'order' => 1,
            'is_visible' => true,
        ]);

        $course->enrollments()->create([
            'user_id' => $user->id,
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $this->reset(['editingCourseId', 'existingCoverImage', 'courseIconUpload']);
        $this->showCreateModal = false;
        $this->loadData();
        session()->flash('success', "Curso '{$course->fullname}' creado exitosamente.");
    }

    public function deleteCourse($courseId)
    {
        $this->ensureStaff();
        $user = Auth::user();
        $course = Course::with('sections.activities')
            ->when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
            ->findOrFail($courseId);

        // Preservar snapshot histórico de reportes y reconocimientos antes de eliminar el curso
        $quizIds = $course->sections
            ->flatMap(fn($s) => $s->activities)
            ->where('type', 'quiz')
            ->pluck('actable_id')
            ->filter()
            ->values();

        if ($quizIds->isNotEmpty()) {
            \App\Models\QuizAttempt::with(['user', 'quiz.activity.section.course', 'quiz.questions', 'answers'])
                ->whereIn('quiz_id', $quizIds)
                ->where('status', 'finished')
                ->get()
                ->each(fn($att) => $att->update($att->buildHistoricalSnapshotData()));
        }

        $course->delete();
        $this->loadData();
        session()->flash('success', "Curso eliminado correctamente (los reportes y reconocimientos históricos se conservan intactos).");
    }

    public function render()
    {
        $user = Auth::user();
        $courses = Course::with(['category', 'teachers', 'enrollments', 'institution'])
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->where('institution_id', $user->institution_id);
            })
            ->latest()
            ->paginate(8);

        return view('livewire.admin.course-manager', [
            'courses' => $courses,
        ]);
    }
}
