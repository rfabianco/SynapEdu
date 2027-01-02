<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\Locked;
use App\Models\Quiz;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseActivity;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\GradeItem;

class QuizManager extends Component
{
    use WithPagination, WithFileUploads;
    // ── Paso 1: Navegación ──────────────────────────────────────────
    public string $step = 'list'; // list | create | questions
    #[Locked]
    public ?int   $editingActivityId = null;
    public ?int   $selectedCourseId = null;
    public ?int   $selectedSectionId = null;

    // ── Paso 2: Configuración del Quiz y Partes del Examen ──────────
    public string $quizTitle        = '';
    public string $quizDescription  = '';
    public string $timeLimit        = '45';
    public string $attemptsAllowed  = '1';
    public string $maxGrade           = '20';
    public string $passingScore       = '60';
    public bool   $isPaid             = false;
    public string $price              = '35000';
    public bool   $showScoreToStudent  = true;
    public bool   $showReviewToStudent = false;
    public bool   $enableAntiCheat     = true;
    public bool   $shuffleQuestions   = true;
    public bool   $shuffleAnswers   = true;
    public string $timeOpen         = '';
    public string $timeClose        = '';

    public array $partsConfig = [
        ['number' => 1, 'title' => 'Parte 1', 'description' => 'Conceptos Fundamentales', 'target_questions' => 5],
        ['number' => 2, 'title' => 'Parte 2', 'description' => 'Aplicación y Análisis', 'target_questions' => 7],
        ['number' => 3, 'title' => 'Parte 3', 'description' => 'Resolución de Casos', 'target_questions' => 3],
    ];

    // ── Paso 3: Banco de Preguntas (10 Tipos Moodle 1.9) ────────────
    #[Locked]
    public ?int   $currentQuizId      = null;
    #[Locked]
    public ?int   $editingQuestionId  = null;
    public int    $selectedPartNumber = 1;
    public string $questionText       = '';
    public string $generalFeedback    = '';
    public string $questionVideoUrl   = '';
    public $questionVideoUpload       = null;
    public bool   $questionRequireVideoWatch = true;
    public string $questionType       = 'multiple_choice';
    public string $questionPoints     = '2';

    // 1. Opción Múltiple / 2. Verdadero-Falso
    public bool  $multipleAnswersAllowed = false;
    public bool  $questionShuffleAnswers = true; // Aleatorizar respuestas por pregunta individual
    public bool  $keepOptionsForNext = false; // Modo KET A2: conservar imagen/instrucciones y opciones de respuesta
    public string $ketSubQuestion = '';
    public array $optionImageUploads = [];
    public array $options = [
        ['id' => 'a', 'text' => '', 'is_correct' => true,  'feedback' => '', 'image' => ''],
        ['id' => 'b', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
        ['id' => 'c', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
        ['id' => 'd', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
    ];

    // 3. Respuesta Corta (Short Answer)
    public bool  $shortAnswerCaseSensitive = false;
    public array $shortAnswers = [
        ['text' => '', 'grade_fraction' => 100, 'feedback' => ''],
        ['text' => '', 'grade_fraction' => 100, 'feedback' => ''],
    ];

    // 4. Numérica (Numerical)
    public string $numericalAnswer    = '';
    public string $numericalTolerance = '0.05';
    public string $numericalUnit      = '';
    public string $numericalFeedback  = '';

    // 5. Calculada (Calculated)
    public string $calculatedFormula   = '{a} + {b}';
    public string $calculatedTolerance = '0.1';
    public array  $calculatedWildcards = [
        'a' => ['min' => 2, 'max' => 20, 'sample' => 10],
        'b' => ['min' => 5, 'max' => 30, 'sample' => 15],
    ];

    // 6. Emparejamiento (Matching) & 8. Emparejamiento Aleatorio
    public array $matchingPairs = [
        ['stem' => '', 'answer' => ''],
        ['stem' => '', 'answer' => ''],
        ['stem' => '', 'answer' => ''],
    ];
    public array $matchingDistractors = []; // Opciones de respuesta adicionales (ej. 5 preguntas y 8 opciones)
    public array $matchingExtraStems  = []; // Opciones de pregunta extra (premisas adicionales)
    public int $randomMatchingCount = 3;

    // 9. Ensayo (Essay)
    public int    $essayLines      = 10;
    public string $essayGraderInfo = '';

    // Listas
    public $courses;
    public $currentQuiz = null;

    protected function ensureStaff(): void
    {
        $user = auth()->user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            abort(403);
        }
    }

    protected function findScopedQuiz(int $quizId): Quiz
    {
        $this->ensureStaff();
        $user = auth()->user();
        return Quiz::with(['questions', 'activity.section.course'])
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->whereHas('activity.section.course', fn($cq) => $cq->where('institution_id', $user->institution_id));
            })
            ->findOrFail($quizId);
    }

    protected function findScopedActivity(int $activityId): CourseActivity
    {
        $this->ensureStaff();
        $user = auth()->user();
        return CourseActivity::with(['actable', 'section.course'])
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->whereHas('section.course', fn($cq) => $cq->where('institution_id', $user->institution_id));
            })
            ->findOrFail($activityId);
    }

    public function mount()
    {
        $user = auth()->user();
        if (!$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            session()->flash('error', '⚠️ No tienes permisos para gestionar exámenes.');
            return $this->redirectRoute('dashboard');
        }

        $this->courses = Course::with(['category', 'sections', 'gradeItems'])
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->where('institution_id', $user->institution_id);
            })
            ->orderBy('fullname')
            ->get();

        $this->selectedCourseId = $this->courses->first()?->id;
        $this->loadQuizzes();
    }

    public function loadQuizzes()
    {
        $this->resetPage();
    }

    public function addExamPart()
    {
        $nextNum = count($this->partsConfig) + 1;
        $this->partsConfig[] = [
            'number' => $nextNum,
            'title' => "Parte {$nextNum}",
            'description' => '',
            'target_questions' => 5,
        ];
    }

    public function removeExamPart(int $index)
    {
        if (count($this->partsConfig) <= 1) {
            return;
        }
        unset($this->partsConfig[$index]);
        $this->partsConfig = array_values($this->partsConfig);
        foreach ($this->partsConfig as $i => &$part) {
            $part['number'] = $i + 1;
        }
    }

    public function goCreate()
    {
        $this->editingActivityId = null;
        $this->step = 'create';
        $this->quizTitle = '';
        $this->quizDescription = '';
        $this->timeLimit = '45';
        $this->attemptsAllowed = '1';
        $this->maxGrade = '20';
        $this->passingScore = '60';
        $this->isPaid = false;
        $this->price = '35000';
        $this->showScoreToStudent = true;
        $this->showReviewToStudent = false;
        $this->enableAntiCheat = true;
        $this->shuffleQuestions = true;
        $this->shuffleAnswers = true;
        $this->timeOpen = '';
        $this->timeClose = '';
        $this->partsConfig = [
            ['number' => 1, 'title' => 'Parte 1', 'description' => 'Conceptos Fundamentales', 'target_questions' => 5],
            ['number' => 2, 'title' => 'Parte 2', 'description' => 'Aplicación y Análisis', 'target_questions' => 7],
            ['number' => 3, 'title' => 'Parte 3', 'description' => 'Resolución de Casos', 'target_questions' => 3],
        ];
        $this->selectedSectionId = null;

        if ($this->selectedCourseId) {
            $course = Course::with('sections')->find($this->selectedCourseId);
            $this->selectedSectionId = $course?->sections?->first()?->id;
        }
        $this->dispatch('summernote-set', model: 'quizDescription', content: '');
    }

    public function goEdit(int $activityId)
    {
        $activity = $this->findScopedActivity($activityId);
        $quiz = $this->findScopedQuiz((int) $activity->actable_id);

        $this->editingActivityId  = $activity->id;
        $this->currentQuizId      = $quiz->id;
        $this->quizTitle          = $activity->title;
        $this->quizDescription    = $activity->description ?? '';
        $this->selectedCourseId   = $activity->section?->course_id;
        $this->selectedSectionId  = $activity->course_section_id;
        $this->timeLimit          = (string) ($quiz->time_limit_minutes ?: 45);
        $this->attemptsAllowed    = (string) ($quiz->attempts_allowed ?: 1);
        $this->maxGrade           = (string) ($quiz->max_grade ?: 20);
        $this->passingScore       = (string) ($quiz->passing_score ?? 60);
        $this->isPaid             = (bool) $quiz->is_paid;
        $this->price              = (string) (($quiz->price ?? 0) > 0 ? $quiz->price : '35000');
        $this->showScoreToStudent = (bool) $quiz->show_score_to_student;
        $this->showReviewToStudent = (bool) ($quiz->show_review_to_student ?? false);
        $this->enableAntiCheat    = (bool) ($quiz->enable_anti_cheat ?? true);
        $this->shuffleQuestions   = (bool) ($quiz->shuffle_questions ?? true);
        $this->shuffleAnswers     = (bool) ($quiz->shuffle_answers ?? true);
        $this->timeOpen           = $quiz->time_open ? $quiz->time_open->format('Y-m-d\TH:i') : '';
        $this->timeClose          = $quiz->time_close ? $quiz->time_close->format('Y-m-d\TH:i') : '';

        if (!empty($quiz->parts_config) && is_array($quiz->parts_config)) {
            $this->partsConfig = $quiz->parts_config;
        } else {
            $this->partsConfig = [
                ['number' => 1, 'title' => 'Parte 1', 'description' => 'Conceptos Fundamentales', 'target_questions' => 5],
            ];
        }

        $this->step = 'create';
        $this->dispatch('summernote-set', model: 'quizDescription', content: $this->quizDescription);
    }

    public function saveQuiz()
    {
        $this->ensureStaff();
        $user = auth()->user();

        $this->validate([
            'quizTitle'         => 'required|string|min:3|max:255',
            'selectedCourseId'  => 'required|exists:courses,id',
            'selectedSectionId' => 'required|exists:course_sections,id',
            'timeLimit'         => 'required|numeric|min:1',
            'attemptsAllowed'   => 'required|numeric|min:1',
            'maxGrade'          => 'required|numeric|min:1',
        ]);

        $course = Course::when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
            ->findOrFail($this->selectedCourseId);

        $section = CourseSection::where('course_id', $course->id)
            ->findOrFail($this->selectedSectionId);

        $normalizedParts = [];
        foreach (array_values($this->partsConfig) as $idx => $part) {
            $normalizedParts[] = [
                'number' => $idx + 1,
                'title' => trim($part['title'] ?? ('Parte ' . ($idx + 1))),
                'description' => trim($part['description'] ?? ''),
                'target_questions' => max(1, (int) ($part['target_questions'] ?? 1)),
            ];
        }

        if ($this->editingActivityId) {
            $activity = $this->findScopedActivity($this->editingActivityId);
            $quiz = $this->findScopedQuiz((int) $activity->actable_id);

            $quiz->update([
                'time_limit_minutes'    => (int) $this->timeLimit,
                'attempts_allowed'      => (int) $this->attemptsAllowed,
                'max_grade'             => (float) $this->maxGrade,
                'is_paid'               => $this->isPaid,
                'price'                 => $this->isPaid ? (float) $this->price : 0.00,
                'show_score_to_student' => $this->showScoreToStudent,
                'show_review_to_student' => $this->showReviewToStudent,
                'enable_anti_cheat'     => $this->enableAntiCheat,
                'passing_score'         => (float) $this->passingScore,
                'shuffle_questions'     => $this->shuffleQuestions,
                'shuffle_answers'       => $this->shuffleAnswers,
                'time_open'             => $this->timeOpen  ?: null,
                'time_close'            => $this->timeClose ?: null,
                'parts_config'          => $normalizedParts,
            ]);

            $activity->update([
                'course_section_id' => $section->id,
                'title'             => $this->quizTitle,
                'description'       => $this->quizDescription,
                'max_score'         => (float) $this->maxGrade,
            ]);

            GradeItem::where('course_activity_id', $activity->id)->update([
                'course_id' => $course->id,
                'item_name' => $this->quizTitle,
                'grademax'  => (float) $this->maxGrade,
            ]);

            $this->editingActivityId = null;
            $this->step = 'list';
            $this->loadQuizzes();
            session()->flash('success', "✅ Cuestionario '{$this->quizTitle}' actualizado correctamente.");
            return;
        }

        $quiz = Quiz::create([
            'time_limit_minutes'    => (int) $this->timeLimit,
            'attempts_allowed'      => (int) $this->attemptsAllowed,
            'max_grade'             => (float) $this->maxGrade,
            'is_paid'               => $this->isPaid,
            'price'                 => $this->isPaid ? (float) $this->price : 0.00,
            'show_score_to_student' => $this->showScoreToStudent,
            'enable_anti_cheat'     => $this->enableAntiCheat,
            'passing_score'         => (float) $this->passingScore,
            'shuffle_questions'     => $this->shuffleQuestions,
            'shuffle_answers'       => $this->shuffleAnswers,
            'time_open'             => $this->timeOpen  ?: null,
            'time_close'            => $this->timeClose ?: null,
            'parts_config'          => $normalizedParts,
        ]);

        $order   = ($section->activities()->max('order') ?? 0) + 1;

        $activity = CourseActivity::create([
            'course_section_id'  => $section->id,
            'title'              => $this->quizTitle,
            'description'        => $this->quizDescription,
            'type'               => 'quiz',
            'actable_type'       => Quiz::class,
            'actable_id'         => $quiz->id,
            'order'              => $order,
            'max_score'          => (float) $this->maxGrade,
            'require_completion' => true,
        ]);

        GradeItem::create([
            'course_id'          => $this->selectedCourseId,
            'item_name'          => $this->quizTitle,
            'item_type'          => 'activity',
            'course_activity_id' => $activity->id,
            'grademin'           => 0.00,
            'grademax'           => (float) $this->maxGrade,
        ]);

        $this->currentQuizId = $quiz->id;
        $this->currentQuiz   = Quiz::with('questions')->findOrFail($quiz->id);
        $this->partsConfig   = $normalizedParts;
        $this->selectedPartNumber = 1;
        $this->step = 'questions';
        $this->resetQuestionForm();

        $totalMeta = collect($normalizedParts)->sum('target_questions');
        session()->flash('success', "✅ Cuestionario '{$this->quizTitle}' creado con " . count($normalizedParts) . " partes (Total meta: {$totalMeta} preguntas).");
        $this->loadQuizzes();
    }

    public function goToQuestions(int $activityId)
    {
        $activity = $this->findScopedActivity($activityId);
        $this->currentQuizId = $activity->actable_id;
        $this->currentQuiz   = $this->findScopedQuiz($this->currentQuizId);
        $this->quizTitle     = $activity->title;

        if (!empty($this->currentQuiz->parts_config)) {
            $this->partsConfig = $this->currentQuiz->parts_config;
        } else {
            $this->partsConfig = [
                ['number' => 1, 'title' => 'Parte 1', 'description' => 'Conceptos Fundamentales', 'target_questions' => 5],
                ['number' => 2, 'title' => 'Parte 2', 'description' => 'Aplicación y Análisis', 'target_questions' => 7],
                ['number' => 3, 'title' => 'Parte 3', 'description' => 'Resolución de Casos', 'target_questions' => 3],
            ];
            $this->currentQuiz->update(['parts_config' => $this->partsConfig]);
        }

        $this->selectedPartNumber = 1;
        $this->step = 'questions';
        $this->resetQuestionForm();
    }

    public function updatedQuestionType($value)
    {
        if ($value !== 'cloze' && preg_match('/\{1:(MULTICHOICE|SHORTANSWER|NUMERICAL):[^}]+\}/i', $this->questionText)) {
            $cleaned = preg_replace('/\s*\{1:(MULTICHOICE|SHORTANSWER|NUMERICAL):[^}]+\}\s*/i', ' ', $this->questionText);
            $this->questionText = trim((string) $cleaned);
            $this->dispatch('summernote-set', model: 'questionText', content: $this->questionText);
        }

        if ($value === 'true_false') {
            $this->options = [
                ['id' => 'true',  'text' => 'Verdadero', 'is_correct' => true,  'feedback' => '', 'image' => ''],
                ['id' => 'false', 'text' => 'Falso',     'is_correct' => false, 'feedback' => '', 'image' => ''],
            ];
            $this->optionImageUploads = [];
        } elseif ($value === 'multiple_choice') {
            $this->options = [
                ['id' => 'a', 'text' => '', 'is_correct' => true,  'feedback' => '', 'image' => ''],
                ['id' => 'b', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
                ['id' => 'c', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
                ['id' => 'd', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
            ];
            $this->optionImageUploads = [];
        } elseif ($value === 'description') {
            $this->questionPoints = '0';
        }
    }

    public function setCorrectOption(string $optId)
    {
        if ($this->multipleAnswersAllowed) {
            foreach ($this->options as &$opt) {
                if ($opt['id'] === $optId) {
                    $opt['is_correct'] = !$opt['is_correct'];
                }
            }
        } else {
            foreach ($this->options as &$opt) {
                $opt['is_correct'] = ($opt['id'] === $optId);
            }
        }
    }

    public function addMcOption()
    {
        $letters = range('a', 'z');
        $nextId = $letters[count($this->options)] ?? ('opt_' . (count($this->options) + 1));
        $this->options[] = ['id' => $nextId, 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''];
    }

    public function removeMcOptionImage(int $index)
    {
        if (isset($this->options[$index])) {
            $this->options[$index]['image'] = '';
        }
        unset($this->optionImageUploads[$index]);
    }

    public function addShortAnswerRow()
    {
        $this->shortAnswers[] = ['text' => '', 'grade_fraction' => 100, 'feedback' => ''];
    }

    public function addMatchingPair()
    {
        $this->matchingPairs[] = ['stem' => '', 'answer' => ''];
    }

    public function removeMatchingPair(int $idx)
    {
        if (count($this->matchingPairs) <= 2) return;
        unset($this->matchingPairs[$idx]);
        $this->matchingPairs = array_values($this->matchingPairs);
    }

    public function addMatchingDistractor()
    {
        $this->matchingDistractors[] = '';
    }

    public function removeMatchingDistractor(int $idx)
    {
        unset($this->matchingDistractors[$idx]);
        $this->matchingDistractors = array_values($this->matchingDistractors);
    }

    public function addMatchingExtraStem()
    {
        $this->matchingExtraStems[] = '';
    }

    public function removeMatchingExtraStem(int $idx)
    {
        unset($this->matchingExtraStems[$idx]);
        $this->matchingExtraStems = array_values($this->matchingExtraStems);
    }

    public function detectCalculatedWildcards()
    {
        $combined = $this->questionText . ' ' . $this->calculatedFormula;
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', $combined, $matches);
        $vars = array_unique($matches[1] ?? []);
        if (empty($vars)) {
            $vars = ['a', 'b'];
        }
        $newWildcards = [];
        foreach ($vars as $v) {
            $min = (float) ($this->calculatedWildcards[$v]['min'] ?? 2);
            $max = (float) ($this->calculatedWildcards[$v]['max'] ?? 20);
            $sample = rand((int) $min, (int) max($min + 1, $max));
            $newWildcards[$v] = [
                'min' => $min,
                'max' => $max,
                'sample' => $sample,
            ];
        }
        $this->calculatedWildcards = $newWildcards;
    }

    public function insertClozeSnippet(string $snippetType)
    {
        $snippet = match ($snippetType) {
            'multichoice' => ' {1:MULTICHOICE:=Respuesta Correcta~Opción Incorrecta 1~Opción Incorrecta 2} ',
            'shortanswer' => ' {1:SHORTANSWER:=París} ',
            'numerical'   => ' {1:NUMERICAL:=10:0.5} ',
            default       => ' {1:SHORTANSWER:=Respuesta} ',
        };
        $this->questionText .= $snippet;
        $this->dispatch('summernote-append', model: 'questionText', snippet: $snippet);
    }

    public function saveQuestion()
    {
        $this->ensureStaff();
        $cleanQuestionText = trim(strip_tags($this->questionText, '<img>'));
        if (empty($cleanQuestionText)) {
            $this->addError('questionText', 'El enunciado o texto de la pregunta es obligatorio.');
            return;
        }

        $quiz = $this->findScopedQuiz((int) $this->currentQuizId);
        $activity = $quiz->activity;
        $courseId = $activity?->section?->course_id ?? $this->selectedCourseId;

        $category = QuestionCategory::firstOrCreate(
            ['course_id' => $courseId, 'name' => 'Banco de Preguntas General'],
            ['info' => 'Preguntas del cuestionario']
        );

        $points = $this->questionType === 'description' ? 0.0 : max(0.5, (float) $this->questionPoints);
        $payloadOptions = [];
        $finalQuestionText = $this->questionText;

        // Evitar que queden snippets Cloze residuales en preguntas que no son de tipo Cloze (ej. Ensayo)
        if ($this->questionType !== 'cloze' && preg_match('/\{1:(MULTICHOICE|SHORTANSWER|NUMERICAL):[^}]+\}/i', $finalQuestionText)) {
            $finalQuestionText = trim((string) preg_replace('/\s*\{1:(MULTICHOICE|SHORTANSWER|NUMERICAL):[^}]+\}\s*/i', ' ', $finalQuestionText));
        }

        // Validar y estructurar según los 10 tipos de Moodle 1.9
        if ($this->questionType === 'multiple_choice' || $this->questionType === 'true_false') {
            $instIdForOpts = $quiz->activity?->section?->course?->institution_id ?? auth()->user()?->institution_id;
            $optFolder = \App\Support\InstitutionStorageManager::baseFolder(null, $instIdForOpts) . '/quiz_options';

            foreach ($this->options as $idx => &$optRow) {
                if (!empty($this->optionImageUploads[$idx])) {
                    $this->validate([
                        "optionImageUploads.{$idx}" => 'image|mimes:jpg,jpeg,png,gif,webp|max:5120',
                    ]);
                    $storedOptImg = $this->optionImageUploads[$idx]->store($optFolder, 'public');
                    $optRow['image'] = '/storage/' . $storedOptImg;
                } elseif (!isset($optRow['image'])) {
                    $optRow['image'] = '';
                }
            }
            unset($optRow);

            $filteredChoices = array_values(array_filter(
                $this->options,
                fn($o) => !empty(trim((string) ($o['text'] ?? ''))) || !empty(trim((string) ($o['image'] ?? '')))
            ));
            if (count($filteredChoices) < 2) {
                $this->addError('options.0.text', 'Debes ingresar al menos 2 opciones de respuesta (texto o imagen).');
                return;
            }
            // Asegurar al menos una correcta
            if (!collect($filteredChoices)->contains(fn($c) => !empty($c['is_correct']))) {
                $filteredChoices[0]['is_correct'] = true;
            }
            $payloadOptions = $this->questionType === 'multiple_choice'
                ? [
                    'multiple_answers' => $this->multipleAnswersAllowed,
                    'shuffle_answers'  => (bool) $this->questionShuffleAnswers,
                    'choices'          => $filteredChoices,
                ]
                : $filteredChoices;

        } elseif ($this->questionType === 'short_answer') {
            $validAnswers = array_values(array_filter($this->shortAnswers, fn($a) => !empty(trim($a['text']))));
            if (empty($validAnswers)) {
                $this->addError('questionText', 'Debes definir al menos una respuesta corta aceptada.');
                return;
            }
            $payloadOptions = [
                'case_sensitive' => $this->shortAnswerCaseSensitive,
                'answers' => $validAnswers,
            ];

        } elseif ($this->questionType === 'numerical') {
            $numStr = str_replace(',', '.', trim($this->numericalAnswer));
            if ($numStr === '' || !is_numeric($numStr)) {
                $this->addError('questionText', 'Debes especificar un valor numérico válido como respuesta exacta.');
                return;
            }
            $payloadOptions = [
                'answer' => (float) $numStr,
                'tolerance' => abs((float) str_replace(',', '.', $this->numericalTolerance)),
                'unit' => trim($this->numericalUnit),
                'feedback' => $this->numericalFeedback,
            ];

        } elseif ($this->questionType === 'calculated') {
            if (empty(trim($this->calculatedFormula))) {
                $this->addError('questionText', 'Debes ingresar la fórmula matemática (ej: {a} + {b}).');
                return;
            }
            $this->detectCalculatedWildcards();
            $sampleVars = [];
            foreach ($this->calculatedWildcards as $varName => $cfg) {
                $sampleVars[$varName] = (float) ($cfg['sample'] ?? 10);
                // Reemplazar en el enunciado para mostrar el valor generado o guardar ambos
                $finalQuestionText = str_replace('{' . $varName . '}', '<strong>' . $sampleVars[$varName] . '</strong>', $finalQuestionText);
            }
            $computed = Question::evaluateMathFormula($this->calculatedFormula, $sampleVars) ?? 0.0;
            $payloadOptions = [
                'formula' => $this->calculatedFormula,
                'wildcards' => $this->calculatedWildcards,
                'sample_values' => $sampleVars,
                'computed_answer' => $computed,
                'tolerance' => abs((float) str_replace(',', '.', $this->calculatedTolerance)),
            ];

        } elseif ($this->questionType === 'matching') {
            $validPairs = array_values(array_filter($this->matchingPairs, fn($p) => !empty(trim($p['stem'] ?? '')) && !empty(trim($p['answer'] ?? ''))));
            $validDistractors = array_values(array_filter(array_map('trim', $this->matchingDistractors), fn($d) => $d !== ''));
            $validExtraStems = array_values(array_filter(array_map('trim', $this->matchingExtraStems), fn($s) => $s !== ''));
            if (count($validPairs) < 2) {
                $this->addError('questionText', 'Para Emparejamiento debes definir al menos 2 preguntas con su respuesta correcta.');
                return;
            }
            $payloadOptions = [
                'pairs'           => $validPairs,
                'distractors'     => $validDistractors,
                'extra_stems'     => $validExtraStems,
                'shuffle_answers' => (bool) $this->questionShuffleAnswers,
            ];

        } elseif ($this->questionType === 'random_short_answer_matching') {
            // Buscar preguntas de respuesta corta en el curso o usar los pares definidos
            $shortQuestions = Question::where('type', 'short_answer')->latest()->take(max(2, $this->randomMatchingCount))->get();
            $pairs = [];
            foreach ($shortQuestions as $sq) {
                $ansList = $sq->options['answers'] ?? [];
                $firstAns = $ansList[0]['text'] ?? '';
                if ($firstAns !== '') {
                    $pairs[] = [
                        'stem' => trim(strip_tags($sq->question_text)),
                        'answer' => $firstAns,
                    ];
                }
            }
            // Complementar con los pares manuales si aún no hay suficientes preguntas cortas
            foreach ($this->matchingPairs as $mp) {
                if (!empty(trim($mp['stem'])) && !empty(trim($mp['answer']))) {
                    $pairs[] = $mp;
                }
            }
            if (count($pairs) < 2) {
                $this->addError('questionText', 'Crea primero al menos 2 preguntas de Respuesta Corta o llena los pares abajo.');
                return;
            }
            $payloadOptions = [
                'pairs' => array_slice($pairs, 0, max(2, $this->randomMatchingCount)),
                'random_count' => $this->randomMatchingCount,
            ];

        } elseif ($this->questionType === 'cloze') {
            $tempQ = new Question(['question_text' => $this->questionText, 'type' => 'cloze']);
            $segments = $tempQ->parseClozeSegments();
            $blanks = array_filter($segments, fn($s) => !empty($s['is_blank']));
            if (empty($blanks)) {
                $this->addError('questionText', 'En preguntas Cloze debes incluir al menos un hueco incrustado como {1:SHORTANSWER:=Respuesta} o {1:MULTICHOICE:=Correcta~Incorrecta}. Usa los botones de ayuda rápida.');
                return;
            }
            $payloadOptions = [
                'blanks_count' => count($blanks),
            ];

        } elseif ($this->questionType === 'essay') {
            $payloadOptions = [
                'response_lines' => max(3, (int) $this->essayLines),
                'grader_info' => $this->essayGraderInfo,
                'auto_full_credit_on_submit' => true,
            ];

        } elseif ($this->questionType === 'description') {
            $payloadOptions = [
                'is_information_only' => true,
            ];
        }

        // Modo KET (A2): adjuntar la pregunta específica debajo del bloque de imagen/instrucciones de Summernote
        $ketSupportedTypes = ['multiple_choice', 'true_false', 'matching', 'cloze'];
        if (in_array($this->questionType, $ketSupportedTypes, true) && $this->keepOptionsForNext && trim($this->ketSubQuestion) !== '') {
            $subQHtml = '<div style="margin-top:12px;padding:10px 14px;border-left:4px solid #4f46e5;background:#eef2ff;border-radius:8px;font-weight:700;color:#1e1b4b;">'
                . nl2br(e(trim($this->ketSubQuestion)))
                . '</div>';
            $finalQuestionText = $finalQuestionText . $subQHtml;
        }

        $plainTitle = (in_array($this->questionType, $ketSupportedTypes, true) && $this->keepOptionsForNext && trim($this->ketSubQuestion) !== '')
            ? trim($this->ketSubQuestion)
            : (trim(strip_tags($finalQuestionText)) ?: 'Pregunta ' . strtoupper($this->questionType));

        $videoUrl = trim($this->questionVideoUrl) ?: null;
        if ($this->questionVideoUpload) {
            $this->validate(['questionVideoUpload' => 'file|mimes:mp4,webm,ogg|max:51200']);
            $instId = $quiz->activity?->section?->course?->institution_id ?? auth()->user()?->institution_id;
            $folder = \App\Support\InstitutionStorageManager::baseFolder(null, $instId) . '/videos';
            $stored = $this->questionVideoUpload->store($folder, 'public');
            $videoUrl = '/storage/' . $stored;
        }

        $partObj = collect($this->partsConfig)->firstWhere('number', (int) $this->selectedPartNumber);
        $partTitle = $partObj['title'] ?? ('Parte ' . $this->selectedPartNumber);

        if ($this->editingQuestionId) {
            $question = $quiz->questions()->where('questions.id', $this->editingQuestionId)->firstOrFail();
            $question->update([
                'name'                => mb_substr($plainTitle, 0, 60),
                'question_text'       => $finalQuestionText,
                'type'                => $this->questionType,
                'default_mark'        => $points,
                'general_feedback'    => $this->generalFeedback ?: null,
                'video_url'           => $videoUrl,
                'require_video_watch' => $videoUrl ? (bool) $this->questionRequireVideoWatch : false,
                'options'             => $payloadOptions,
            ]);

            $quiz->questions()->updateExistingPivot($question->id, [
                'max_mark'    => $points,
                'part_number' => (int) $this->selectedPartNumber,
                'part_title'  => $partTitle,
            ]);

            $this->currentQuiz = Quiz::with('questions')->findOrFail($this->currentQuizId);
            $this->editingQuestionId = null;
            $this->resetQuestionForm();
            $this->dispatch('summernote-reset');
            session()->flash('success', "✅ Pregunta actualizada correctamente en '{$partTitle}'.");
            return;
        }

        $question = Question::create([
            'category_id'      => $category->id,
            'name'             => mb_substr($plainTitle, 0, 60),
            'question_text'    => $finalQuestionText,
            'type'             => $this->questionType,
            'default_mark'     => $points,
            'general_feedback' => $this->generalFeedback ?: null,
            'video_url'        => $videoUrl,
            'require_video_watch' => $videoUrl ? (bool) $this->questionRequireVideoWatch : false,
            'options'          => $payloadOptions,
        ]);

        $nextOrder = $quiz->questions()->count() + 1;
        $quiz->questions()->attach($question->id, [
            'order'       => $nextOrder,
            'max_mark'    => $points,
            'part_number' => (int) $this->selectedPartNumber,
            'part_title'  => $partTitle,
        ]);

        $this->currentQuiz = Quiz::with('questions')->findOrFail($this->currentQuizId);

        // Avanzar automáticamente a la siguiente parte si ya se completó la meta
        $currentPartCount = $this->currentQuiz->questions
            ->where('pivot.part_number', (int) $this->selectedPartNumber)
            ->count();
        $targetForPart = (int) ($partObj['target_questions'] ?? 0);

        if ($targetForPart > 0 && $currentPartCount >= $targetForPart) {
            foreach ($this->partsConfig as $p) {
                $pCount = $this->currentQuiz->questions->where('pivot.part_number', (int) $p['number'])->count();
                if ($pCount < (int) $p['target_questions']) {
                    $this->selectedPartNumber = (int) $p['number'];
                    break;
                }
            }
        }

        $typeLabel = Question::moodleTypes()[$this->questionType]['label'] ?? $this->questionType;
        if (in_array($this->questionType, ['multiple_choice', 'true_false', 'matching', 'cloze'], true) && $this->keepOptionsForNext) {
            // Modo KET (A2): conservar imagen/instrucciones en Summernote y opciones/pares; limpiar solo la pregunta específica
            $this->ketSubQuestion = '';
            $this->generalFeedback = '';
            $this->optionImageUploads = [];
            $this->dispatch('summernote-set', model: 'generalFeedback', content: '');
            $this->dispatch('summernote-set', model: 'questionText', content: $this->questionText);
            session()->flash('success', "✅ Pregunta #{$nextOrder} guardada (Modo KET A2: imagen, instrucciones y opciones conservadas — escribe la siguiente pregunta).");
            return;
        }

        $this->resetQuestionForm();
        $this->dispatch('summernote-reset');
        session()->flash('success', "✅ Pregunta #{$nextOrder} ({$typeLabel}) añadida a '{$partTitle}'.");
    }

    public function editQuestion(int $questionId)
    {
        $this->ensureStaff();
        $quiz = $this->findScopedQuiz((int) $this->currentQuizId);
        $q = $quiz->questions()->where('questions.id', $questionId)->firstOrFail();

        $this->editingQuestionId = $q->id;
        $this->selectedPartNumber = (int) ($q->pivot->part_number ?? 1);
        $this->questionType = $q->type;
        $this->questionPoints = (string) ($q->pivot->max_mark ?? $q->default_mark ?? 2);
        $this->questionText = $q->question_text ?? '';
        $this->generalFeedback = $q->general_feedback ?? '';
        $this->questionVideoUrl = $q->video_url ?? '';
        $this->questionVideoUpload = null;
        $this->questionRequireVideoWatch = !empty($q->video_url) ? (bool) ($q->require_video_watch ?? false) : true;

        $opts = is_array($q->options) ? $q->options : [];

        if (in_array($q->type, ['multiple_choice', 'true_false'], true)) {
            $this->multipleAnswersAllowed = !empty($opts['multiple_answers']);
            $this->questionShuffleAnswers = array_key_exists('shuffle_answers', $opts)
                ? (bool) $opts['shuffle_answers']
                : (bool) ($this->currentQuiz?->shuffle_answers ?? true);
            $choices = isset($opts['choices']) && is_array($opts['choices']) ? $opts['choices'] : $opts;
            if (!empty($choices) && is_array($choices)) {
                $this->options = array_values(array_map(function ($c, $idx) {
                    return [
                        'id'         => $c['id'] ?? chr(97 + $idx),
                        'text'       => (string) ($c['text'] ?? ''),
                        'is_correct' => (bool) ($c['is_correct'] ?? false),
                        'feedback'   => (string) ($c['feedback'] ?? ''),
                        'image'      => (string) ($c['image'] ?? ''),
                    ];
                }, $choices, array_keys($choices)));
            }
            $this->optionImageUploads = [];
        } elseif ($q->type === 'short_answer') {
            $this->shortAnswerCaseSensitive = (bool) ($opts['case_sensitive'] ?? false);
            $answers = $opts['answers'] ?? [];
            $this->shortAnswers = !empty($answers) ? array_values($answers) : [
                ['text' => '', 'grade_fraction' => 100, 'feedback' => ''],
            ];
        } elseif ($q->type === 'numerical') {
            $this->numericalAnswer    = (string) ($opts['answer'] ?? '');
            $this->numericalTolerance = (string) ($opts['tolerance'] ?? '0.05');
            $this->numericalUnit      = (string) ($opts['unit'] ?? '');
            $this->numericalFeedback  = (string) ($opts['feedback'] ?? '');
        } elseif ($q->type === 'calculated') {
            $this->calculatedFormula   = (string) ($opts['formula'] ?? '{a} + {b}');
            $this->calculatedTolerance = (string) ($opts['tolerance'] ?? '0.1');
            if (!empty($opts['wildcards']) && is_array($opts['wildcards'])) {
                $this->calculatedWildcards = $opts['wildcards'];
            }
        } elseif (in_array($q->type, ['matching', 'random_short_answer_matching'], true)) {
            $this->questionShuffleAnswers = array_key_exists('shuffle_answers', $opts)
                ? (bool) $opts['shuffle_answers']
                : (bool) ($this->currentQuiz?->shuffle_answers ?? true);
            $pairs = $opts['pairs'] ?? [];
            $this->matchingPairs = !empty($pairs) ? array_values($pairs) : [
                ['stem' => '', 'answer' => ''],
                ['stem' => '', 'answer' => ''],
            ];
            $this->matchingDistractors = array_values($opts['distractors'] ?? []);
            $this->matchingExtraStems  = array_values($opts['extra_stems'] ?? []);
            $this->randomMatchingCount = (int) ($opts['select_count'] ?? 3);
        } elseif ($q->type === 'essay') {
            $this->essayLines      = (int) ($opts['response_lines'] ?? 10);
            $this->essayGraderInfo = (string) ($opts['grader_info'] ?? '');
        }

        $this->dispatch('summernote-set', model: 'questionText', content: $this->questionText);
        $this->dispatch('summernote-set', model: 'generalFeedback', content: $this->generalFeedback);
    }

    public function cancelEditQuestion()
    {
        $this->editingQuestionId = null;
        $this->resetQuestionForm();
        $this->dispatch('summernote-reset');
    }

    public function removeQuestion(int $questionId)
    {
        $quiz = $this->findScopedQuiz((int) $this->currentQuizId);
        $quiz->questions()->detach($questionId);
        if ($this->editingQuestionId === $questionId) {
            $this->cancelEditQuestion();
        }
        $this->currentQuiz = $this->findScopedQuiz((int) $this->currentQuizId);
    }

    public function toggleShowScore(int $quizId)
    {
        $quiz = $this->findScopedQuiz($quizId);
        $quiz->update([
            'show_score_to_student' => !$quiz->show_score_to_student,
        ]);
        $state = $quiz->show_score_to_student ? 'HABILITADO' : 'DESHABILITADO';
        session()->flash('success', "👁️ Mostrar Calificación Obtenida (pts) al estudiante: {$state}.");
    }

    public function toggleAntiCheat(int $quizId)
    {
        $quiz = $this->findScopedQuiz($quizId);
        $quiz->update([
            'enable_anti_cheat' => !$quiz->enable_anti_cheat,
        ]);
        $state = $quiz->enable_anti_cheat ? 'ACTIVADO (Bloquea copiado, traducción y expulsa si cambia de ventana)' : 'DESACTIVADO';
        session()->flash('success', "🛡️ Modo Anti-Copia / Anti-IA / Anti-Traducción: {$state}.");
    }

    public function deleteQuiz(int $activityId)
    {
        $activity = $this->findScopedActivity($activityId);
        if ($activity->actable) {
            // Preservar snapshot histórico de reportes y reconocimientos antes de eliminar el examen
            \App\Models\QuizAttempt::with(['user', 'quiz.activity.section.course', 'quiz.questions', 'answers'])
                ->where('quiz_id', $activity->actable_id)
                ->where('status', 'finished')
                ->get()
                ->each(fn($att) => $att->update($att->buildHistoricalSnapshotData()));

            $activity->actable->delete();
        }
        $activity->delete();
        $this->loadQuizzes();
        session()->flash('success', 'Cuestionario eliminado (los reportes y reconocimientos históricos de los estudiantes se conservan intactos).');
    }

    public function goBack()
    {
        $this->editingQuestionId = null;
        $this->step = 'list';
        $this->loadQuizzes();
    }

    protected function resetQuestionForm()
    {
        $this->ketSubQuestion         = '';
        $this->generalFeedback        = '';
        $this->questionVideoUrl       = '';
        $this->questionVideoUpload    = null;
        $this->questionRequireVideoWatch = true;
        $this->questionPoints         = $this->questionType === 'description' ? '0' : '2';
        $this->questionShuffleAnswers = (bool) ($this->currentQuiz?->shuffle_answers ?? true);
        $this->optionImageUploads     = [];

        // Modo KET (A2): conservar imagen/instrucciones y opciones de respuesta para la siguiente pregunta
        if (in_array($this->questionType, ['multiple_choice', 'true_false', 'matching', 'cloze'], true) && $this->keepOptionsForNext) {
            return;
        }

        $this->questionText           = '';

        $this->multipleAnswersAllowed = false;
        $this->options = [
            ['id' => 'a', 'text' => '', 'is_correct' => true,  'feedback' => '', 'image' => ''],
            ['id' => 'b', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
            ['id' => 'c', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
            ['id' => 'd', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
        ];
        if ($this->questionType === 'true_false') {
            $this->options = [
                ['id' => 'true',  'text' => 'Verdadero', 'is_correct' => true,  'feedback' => '', 'image' => ''],
                ['id' => 'false', 'text' => 'Falso',     'is_correct' => false, 'feedback' => '', 'image' => ''],
            ];
        }
        $this->shortAnswers = [
            ['text' => '', 'grade_fraction' => 100, 'feedback' => ''],
            ['text' => '', 'grade_fraction' => 100, 'feedback' => ''],
        ];
        $this->numericalAnswer    = '';
        $this->numericalTolerance = '0.05';
        $this->numericalUnit      = '';
        $this->numericalFeedback  = '';
        $this->matchingPairs = [
            ['stem' => '', 'answer' => ''],
            ['stem' => '', 'answer' => ''],
            ['stem' => '', 'answer' => ''],
        ];
        $this->matchingDistractors = [];
        $this->matchingExtraStems  = [];
    }

    public function render()
    {
        $user = auth()->user();
        $sections = [];
        if ($this->selectedCourseId) {
            $sections = CourseSection::where('course_id', $this->selectedCourseId)->orderBy('order')->get();
        }

        $quizzes = CourseActivity::where('type', 'quiz')
            ->with(['section.course.category', 'actable.questions'])
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->whereHas('section.course', fn($cq) => $cq->where('institution_id', $user->institution_id));
            })
            ->when($this->selectedCourseId, function ($q) {
                $q->whereHas('section', fn($sq) =>
                    $sq->where('course_id', $this->selectedCourseId)
                );
            })
            ->latest()
            ->paginate(8);

        return view('livewire.admin.quiz-manager', [
            'quizzes'     => $quizzes,
            'sections'    => $sections,
            'moodleTypes' => Question::moodleTypes(),
        ]);
    }
}
