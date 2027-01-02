<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Locked;
use App\Models\Quiz;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizAttemptResetLog;
use App\Models\StudentQuizPayment;
use Illuminate\Support\Facades\Auth;

class QuizTake extends Component
{
    use WithFileUploads;

    public Quiz $quiz;
    public ?QuizAttempt $attempt = null;
    public array $userAnswers = [];

    #[Locked]
    public array $questionResults = [];

    #[Locked]
    public bool $isFinished = false;

    #[Locked]
    public bool $isTimeExpired = false;

    #[Locked]
    public ?float $score = null;

    #[Locked]
    public bool $isManagingQuestions = false;

    #[Locked]
    public int $remainingSeconds = 1800;

    // Control de Examen de Pago para el Estudiante (con Carga de Imagen del Pago)
    #[Locked]
    public bool $requiresPayment = false;
    public ?StudentQuizPayment $studentPaymentRecord = null;
    public string $studentPaymentMethod = 'transferencia';
    public string $studentPaymentReference = '';
    public string $studentPaymentNotes = '';
    public $studentPaymentImage = null;

    // Reinicio / Borrado de Intento con Justificación (Internet / Energía)
    public bool $showResetAttemptModal = false;
    public ?int $resetTargetUserId = null;
    public string $resetReasonCategory = 'caida_internet';
    public string $resetJustification = '';

    // Modal para Docente/Admin: Ver todos los intentos y bitácora de reinicios justificados
    public bool $showAttemptsAuditModal = false;

    // Aviso al estudiante cuando reingresa al examen después de haber sido expulsado por minimizar o cambiar de página/IA
    public bool $showExpulsionNoticeModal = false;

    // Pantalla de reglas obligatorias antes de iniciar el examen (Anti-Copia / Anti-Traducción / Anti-IA)
    #[Locked]
    public bool $needsRulesAcceptance = false;

    // Bloqueo definitivo cuando el estudiante incumple las reglas Anti-Copia (requiere permiso del Admin)
    #[Locked]
    public bool $isBlockedByAntiCheat = false;

    // Modal de confirmación definitiva antes de enviar el examen (sin más intentos después de enviar)
    public bool $showSubmitConfirmModal = false;

    // Edición rápida de preguntas existentes
    public ?int $editingQuestionId = null;

    // Configuración de Partes del Examen
    public array $partsConfig = [];
    public int $selectedPartNumber = 1;
    // Navegación secuencial por partes para estudiantes
    #[Locked]
    public int $currentPartNumber = 1;
    #[Locked]
    public array $unlockedPartNumbers = [];
    public string $partValidationError = '';

    // Formulario rápido integrado (10 tipos Moodle 1.9)
    public string $newQuestionText = '';
    public string $newGeneralFeedback = '';
    public string $newQuestionType = 'multiple_choice';
    public string $newQuestionPoints = '2';
    public string $newQuestionVideoUrl = '';
    public $newQuestionVideoUpload = null;
    public bool $newQuestionRequireVideoWatch = true;
    public bool   $multipleAnswersAllowed = false;
    public bool   $questionShuffleAnswers = true;
    public bool   $keepOptionsForNext = false;
    public string $ketSubQuestion = '';
    public array  $optionImageUploads = [];
    public array  $newOptions = [
        ['id' => 'a', 'text' => '', 'is_correct' => true,  'feedback' => '', 'image' => ''],
        ['id' => 'b', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
        ['id' => 'c', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
        ['id' => 'd', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
    ];
    public array $shortAnswers = [
        ['text' => '', 'grade_fraction' => 100, 'feedback' => ''],
    ];
    public string $numericalAnswer = '';
    public string $numericalTolerance = '0.05';
    public string $numericalUnit = '';
    public string $calculatedFormula = '{a} + {b}';
    public string $calculatedTolerance = '0.1';
    public array $matchingPairs = [
        ['stem' => '', 'answer' => ''],
        ['stem' => '', 'answer' => ''],
        ['stem' => '', 'answer' => ''],
    ];
    public array $matchingDistractors = []; // Opciones de respuesta adicionales (ej. 5 preguntas y 8 opciones)
    public array $matchingExtraStems  = []; // Opciones de pregunta extra (premisas adicionales)

    public function mount($quizId)
    {
        $this->quiz = Quiz::with(['questions', 'activity.section.course'])->findOrFail($quizId);
        $user = Auth::user();
        $canManage = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);
        $course = $this->quiz->activity?->section?->course;

        if (!$user->isSoftwareOwner() && $course && $course->institution_id !== $user->institution_id) {
            session()->flash('error', '⚠️ Acceso restringido: Este examen pertenece a otra institución.');
            return $this->redirectRoute('dashboard');
        }

        if (!$canManage) {
            $isEnrolled = $course && $course->is_published && $course->enrollments()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->exists();

            if (!$isEnrolled) {
                session()->flash('error', '⚠️ Acceso restringido: No puedes acceder a este examen porque no estás matriculado en el curso.');
                return $this->redirectRoute('dashboard');
            }

            // Verificar ventana de horario habilitada (time_open y time_close)
            if ($this->quiz->time_open && now()->lt($this->quiz->time_open)) {
                session()->flash('error', '⏳ Este examen aún no está abierto. Se habilitará el ' . $this->quiz->time_open->format('d/m/Y h:i A') . '.');
                return $this->redirectRoute('course.show', ['id' => $course->id]);
            }

            if ($this->quiz->time_close && now()->gt($this->quiz->time_close)) {
                $existingAttempt = QuizAttempt::where('quiz_id', $this->quiz->id)
                    ->where('user_id', $user->id)
                    ->latest()
                    ->first();

                if (!$existingAttempt) {
                    session()->flash('error', '🔒 El horario para presentar este examen finalizó el ' . $this->quiz->time_close->format('d/m/Y h:i A') . '.');
                    return $this->redirectRoute('course.show', ['id' => $course->id]);
                }
            }

            // Verificar si el examen es de pago y si el estudiante ya tiene su pago aprobado
            if (!$this->quiz->hasStudentPaid($user->id)) {
                $this->requiresPayment = true;
                $this->studentPaymentRecord = StudentQuizPayment::where('quiz_id', $this->quiz->id)
                    ->where('user_id', $user->id)
                    ->latest()
                    ->first();
                return;
            }
        }

        if (!empty($this->quiz->parts_config)) {
            $this->partsConfig = $this->quiz->parts_config;
        } else {
            $this->partsConfig = [
                ['number' => 1, 'title' => 'Parte 1', 'description' => 'Conceptos Fundamentales', 'target_questions' => 5],
                ['number' => 2, 'title' => 'Parte 2', 'description' => 'Aplicación y Análisis', 'target_questions' => 7],
                ['number' => 3, 'title' => 'Parte 3', 'description' => 'Resolución de Casos', 'target_questions' => 3],
            ];
        }

        $activeParts = $this->getActiveExamParts();
        $firstPartNum = !empty($activeParts) ? (int) $activeParts[0]['number'] : 1;
        $this->currentPartNumber = $firstPartNum;
        $this->unlockedPartNumbers = [$firstPartNum];

        if ($user->hasRole(['super_admin', 'admin', 'teacher', 'manager']) && $this->quiz->questions->isEmpty()) {
            $this->isManagingQuestions = true;
        }

        $this->initAnswerContainers();

        // Buscar el intento actual o más reciente del usuario
        $this->attempt = QuizAttempt::where('quiz_id', $this->quiz->id)
            ->where('user_id', $user->id)
            ->latest()
            ->first();

        if (!$this->attempt && !$this->isManagingQuestions) {
            // Si es estudiante y el examen tiene protección anti-copia, mostrar primero la comunicación oficial de reglas
            if (!$canManage && ($this->quiz->enable_anti_cheat ?? true)) {
                $this->needsRulesAcceptance = true;
            } else {
                $this->startNewAttempt();
            }
        } elseif ($this->attempt) {
            $this->loadSavedAttemptAnswers();
            $this->calculateRemainingSeconds();

            // Si el estudiante incumplió las reglas Anti-Copia o abandonó el examen regresando al Área Personal / Aula Virtual,
            // bloquear acceso hasta que el Admin autorice/reinicie
            if (!$canManage && $this->attempt->status === 'blocked_anticheat') {
                $this->isBlockedByAntiCheat = true;
                return;
            }

            if ($this->remainingSeconds <= 0) {
                $this->isTimeExpired = true;
                if ($this->attempt->status !== 'finished') {
                    $this->finishQuiz(true);
                } else {
                    $this->score = (float) $this->attempt->total_score;
                    $this->isFinished = true;
                }
            } elseif ($this->attempt->status === 'finished') {
                $this->score = (float) $this->attempt->total_score;
                $this->isFinished = true;
                $this->isTimeExpired = true; // Envío confirmado = cerrado definitivamente
            }
        }
    }

    /**
     * El estudiante lee y acepta las reglas institucionales de Seguridad Anti-Copia / Anti-IA / Anti-Traducción
     * para iniciar su intento con el temporizador completo.
     */
    public function acceptRulesAndStartExam()
    {
        $this->needsRulesAcceptance = false;
        if (!$this->attempt) {
            $this->startNewAttempt();
        }
        $activeParts = $this->getActiveExamParts();
        $firstPartNum = !empty($activeParts) ? (int) $activeParts[0]['number'] : 1;
        $this->currentPartNumber = $firstPartNum;
        $this->unlockedPartNumbers = [$firstPartNum];
        $this->partValidationError = '';
        $this->dispatch('exam-started-anticheat');
    }

    /**
     * Devuelve solo las partes del examen que tienen al menos 1 pregunta cargada, ordenadas secuencialmente.
     */
    public function getActiveExamParts(): array
    {
        $active = [];
        foreach ($this->partsConfig as $part) {
            $pNum = (int) ($part['number'] ?? 1);
            $hasQ = $this->quiz->questions->contains(fn($q) => (int) ($q->pivot->part_number ?? 1) === $pNum);
            if ($hasQ) {
                $active[] = $part;
            }
        }
        usort($active, fn($a, $b) => ((int) ($a['number'] ?? 0)) <=> ((int) ($b['number'] ?? 0)));
        return $active;
    }

    /**
     * Valida que todas las preguntas calificables de la parte actual estén respondidas
     * (incluyendo todos los huecos de Cloze y respuestas cortas, incluso si hay una sola pregunta).
     */
    protected function validateCurrentPartAnswers(): ?string
    {
        $currentQuestions = $this->quiz->questions->filter(
            fn($q) => (int) ($q->pivot->part_number ?? 1) === (int) $this->currentPartNumber
        );

        foreach ($currentQuestions as $q) {
            if ($q->type === 'description') {
                continue;
            }
            $ans = $this->userAnswers[$q->id] ?? null;
            if ($q->type === 'matching' || $q->type === 'random_short_answer_matching') {
                $pairs = $q->options['pairs'] ?? [];
                $stems = array_values(array_filter($pairs, fn($p) => !empty(trim($p['stem'] ?? ''))));
                for ($sIdx = 0; $sIdx < count($stems); $sIdx++) {
                    if (empty($ans[$sIdx])) {
                        return __('⚠️ Debes completar todas las preguntas de emparejamiento de esta parte antes de continuar.');
                    }
                }
            } elseif ($q->type === 'cloze') {
                $blanks = array_values(array_filter($q->parseClozeSegments(), fn($s) => !empty($s['is_blank'])));
                foreach ($blanks as $b) {
                    if (!isset($ans[$b['index']]) || trim((string) $ans[$b['index']]) === '') {
                        return __('⚠️ Debes responder todos los espacios en blanco (Cloze) antes de continuar o enviar.');
                    }
                }
            } elseif ($q->type === 'short_answer') {
                if ($ans === null || trim((string) (is_array($ans) ? ($ans['text'] ?? '') : $ans)) === '') {
                    return __('⚠️ Debes escribir la respuesta corta antes de continuar o enviar.');
                }
            } elseif (is_array($ans)) {
                if (empty(array_filter($ans, fn($v) => trim((string) $v) !== ''))) {
                    return __('⚠️ Debes responder todas las preguntas de esta parte antes de continuar.');
                }
            } elseif ($ans === null || trim((string) $ans) === '') {
                return __('⚠️ Debes responder todas las preguntas de esta parte antes de continuar.');
            }
        }

        return null;
    }

    /**
     * Valida que todas las preguntas calificables de la parte actual estén respondidas,
     * guarda el avance y habilita/avanza a la siguiente parte del examen.
     */
    public function goToNextPart()
    {
        $this->partValidationError = '';
        $activeParts = $this->getActiveExamParts();
        if (empty($activeParts)) {
            return;
        }

        $currentIndex = null;
        foreach ($activeParts as $i => $p) {
            if ((int) $p['number'] === (int) $this->currentPartNumber) {
                $currentIndex = $i;
                break;
            }
        }

        if ($currentIndex === null || !isset($activeParts[$currentIndex + 1])) {
            return;
        }

        $error = $this->validateCurrentPartAnswers();
        if ($error !== null) {
            $this->partValidationError = $error;
            return;
        }

        $currentQuestions = $this->quiz->questions->filter(
            fn($q) => (int) ($q->pivot->part_number ?? 1) === (int) $this->currentPartNumber
        );

        // Guardar avance de la parte actual en base de datos
        if ($this->attempt) {
            foreach ($currentQuestions as $question) {
                $rawAns = $this->userAnswers[$question->id] ?? null;
                if ($rawAns !== null && $rawAns !== '' && $rawAns !== []) {
                    $maxMark = (float) $question->pivot->max_mark;
                    $eval = $question->evaluateResponse($rawAns, $maxMark);
                    QuizAttemptAnswer::updateOrCreate(
                        ['attempt_id' => $this->attempt->id, 'question_id' => $question->id],
                        [
                            'student_response' => ['response' => $rawAns],
                            'is_correct'       => $eval['is_correct'],
                            'score_awarded'    => $eval['score'],
                            'feedback'         => $eval['feedback'],
                        ]
                    );
                }
            }
        }

        $nextPartNum = (int) $activeParts[$currentIndex + 1]['number'];
        if (!in_array($nextPartNum, $this->unlockedPartNumbers, true)) {
            $this->unlockedPartNumbers[] = $nextPartNum;
        }
        $this->currentPartNumber = $nextPartNum;
        $this->dispatch('scroll-to-top');
    }

    /**
     * Guarda el avance de la parte actual para no perder respuestas al cambiar de parte.
     */
    protected function saveCurrentPartDraftAnswers(): void
    {
        if (!$this->attempt || $this->isFinished || $this->isBlockedByAntiCheat) {
            return;
        }

        $currentQuestions = $this->quiz->questions->filter(
            fn($q) => (int) ($q->pivot->part_number ?? 1) === (int) $this->currentPartNumber
        );

        foreach ($currentQuestions as $question) {
            $rawAns = $this->userAnswers[$question->id] ?? null;
            if ($rawAns !== null && $rawAns !== '' && $rawAns !== []) {
                $maxMark = (float) $question->pivot->max_mark;
                $eval = $question->evaluateResponse($rawAns, $maxMark);
                QuizAttemptAnswer::updateOrCreate(
                    ['attempt_id' => $this->attempt->id, 'question_id' => $question->id],
                    [
                        'student_response' => ['response' => $rawAns],
                        'is_correct'       => $eval['is_correct'],
                        'score_awarded'    => $eval['score'],
                        'feedback'         => $eval['feedback'],
                    ]
                );
            }
        }
    }

    /**
     * Permite al estudiante regresar a la parte anterior mientras aún tenga tiempo disponible.
     */
    public function goToPreviousPart()
    {
        $this->partValidationError = '';
        $this->calculateRemainingSeconds();

        if ($this->isFinished || $this->isBlockedByAntiCheat || $this->remainingSeconds <= 0) {
            $this->partValidationError = '⏱️ El tiempo del examen ha finalizado. Ya no es posible regresar a partes anteriores.';
            return;
        }

        $activeParts = $this->getActiveExamParts();
        if (empty($activeParts)) {
            return;
        }

        $currentIndex = null;
        foreach ($activeParts as $i => $p) {
            if ((int) $p['number'] === (int) $this->currentPartNumber) {
                $currentIndex = $i;
                break;
            }
        }

        if ($currentIndex === null || $currentIndex <= 0) {
            return;
        }

        $this->saveCurrentPartDraftAnswers();
        $prevPartNum = (int) $activeParts[$currentIndex - 1]['number'];
        if (!in_array($prevPartNum, $this->unlockedPartNumbers, true)) {
            $this->unlockedPartNumbers[] = $prevPartNum;
        }
        $this->currentPartNumber = $prevPartNum;
        $this->dispatch('scroll-to-top');
    }

    /**
     * Permite saltar directamente a cualquier parte ya desbloqueada mientras haya tiempo disponible.
     */
    public function goToPart(int $partNumber)
    {
        $this->partValidationError = '';
        $this->calculateRemainingSeconds();

        if ($this->isFinished || $this->isBlockedByAntiCheat || $this->remainingSeconds <= 0) {
            $this->partValidationError = '⏱️ El tiempo del examen ha finalizado. Ya no es posible cambiar de parte.';
            return;
        }

        $activeParts = $this->getActiveExamParts();
        $validPartNumbers = array_map(fn($p) => (int) ($p['number'] ?? 1), $activeParts);
        if (!in_array($partNumber, $validPartNumbers, true)) {
            return;
        }

        if (!in_array($partNumber, $this->unlockedPartNumbers, true)) {
            $this->partValidationError = '🔒 Completa las preguntas de la parte actual para desbloquear esa sección.';
            return;
        }

        $this->saveCurrentPartDraftAnswers();
        $this->currentPartNumber = $partNumber;
        $this->dispatch('scroll-to-top');
    }

    protected function loadSavedAttemptAnswers(): void
    {
        if (!$this->attempt) {
            return;
        }

        $savedAnswers = QuizAttemptAnswer::where('attempt_id', $this->attempt->id)->get();
        foreach ($savedAnswers as $ans) {
            $val = $ans->student_response['response'] ?? null;
            if ($val !== null) {
                $this->userAnswers[$ans->question_id] = $val;
            }
            $this->questionResults[$ans->question_id] = [
                'is_correct' => (bool) $ans->is_correct,
                'score'      => (float) $ans->score_awarded,
                'feedback'   => $ans->feedback,
            ];
        }
    }

    protected function initAnswerContainers()
    {
        foreach ($this->quiz->questions as $q) {
            if (!isset($this->userAnswers[$q->id])) {
                if (in_array($q->type, ['matching', 'random_short_answer_matching', 'cloze'])) {
                    $this->userAnswers[$q->id] = [];
                } elseif ($q->type === 'multiple_choice' && !empty($q->options['multiple_answers'])) {
                    $this->userAnswers[$q->id] = [];
                } else {
                    $this->userAnswers[$q->id] = '';
                }
            }
        }
    }

    public function calculateRemainingSeconds()
    {
        $limitMinutes = (int) ($this->quiz->time_limit_minutes ?: 30);
        $totalAllowedSeconds = $limitMinutes * 60;

        if ($this->attempt && $this->attempt->started_at) {
            $elapsedSec = max(0, now()->timestamp - $this->attempt->started_at->timestamp);
            $this->remainingSeconds = max(0, $totalAllowedSeconds - $elapsedSec);
        } else {
            $this->remainingSeconds = $totalAllowedSeconds;
        }

        $this->isTimeExpired = ($this->remainingSeconds <= 0);
    }

    /**
     * Permite al estudiante regresar al examen para verificar o corregir sus respuestas
     * SIEMPRE Y CUANDO aún le quede tiempo disponible en el temporizador.
     */
    public function returnToEditAnswers()
    {
        // Una vez confirmado el envío definitivo, el examen queda totalmente cerrado para el estudiante
        if ($this->attempt && $this->attempt->status === 'finished') {
            $this->isTimeExpired = true;
            $this->isFinished = true;
            session()->flash('status', '🔒 Tu examen ya fue enviado definitivamente y quedó cerrado sin más intentos.');
            return;
        }
        $this->calculateRemainingSeconds();

        if ($this->remainingSeconds <= 0 || $this->isTimeExpired) {
            $this->isTimeExpired = true;
            $this->isFinished = true;
            session()->flash('status', '⏰ El tiempo límite del examen ha finalizado. El examen ya se cerró definitivamente.');
            return;
        }

        if ($this->attempt) {
            $this->attempt->update(['status' => 'in_progress']);
        }

        $this->isFinished = false;
        session()->flash('status', '✏️ Has regresado al examen. Puedes verificar o corregir tus respuestas mientras tengas tiempo disponible.');
    }

    /**
     * Cierra definitivamente el examen cuando el temporizador llega a 00:00.
     */
    public function closeExamByTimeout()
    {
        $this->remainingSeconds = 0;
        $this->isTimeExpired = true;

        if (!$this->isFinished) {
            $this->finishQuiz(true);
        }

        session()->flash('status', '🔒 El tiempo del examen ha terminado. El examen se ha cerrado definitivamente.');
    }

    public function reportStudentPayment()
    {
        $rules = [
            'studentPaymentMethod'    => 'required|string',
            'studentPaymentReference' => 'required|string|min:3|max:100',
        ];

        if ($this->studentPaymentImage) {
            $rules['studentPaymentImage'] = 'image|max:5120';
        }

        $this->validate($rules);

        $user = Auth::user();
        $course = $this->quiz->activity?->section?->course;

        $receiptImagePath = $this->studentPaymentRecord?->receipt_image;
        if ($this->studentPaymentImage) {
            $instId = $course?->institution_id ?? $user->institution_id;
            $receiptsFolder = \App\Support\InstitutionStorageManager::baseFolder(null, $instId) . '/receipts';
            $stored = $this->studentPaymentImage->store($receiptsFolder, 'public');
            $receiptImagePath = '/storage/' . $stored;
        }

        $this->studentPaymentRecord = StudentQuizPayment::updateOrCreate(
            [
                'quiz_id' => $this->quiz->id,
                'user_id' => $user->id,
            ],
            [
                'institution_id' => $course?->institution_id ?? $user->institution_id,
                'amount'         => (float) $this->quiz->price,
                'payment_date'   => now()->format('Y-m-d'),
                'payment_method' => $this->studentPaymentMethod,
                'reference'      => trim($this->studentPaymentReference),
                'receipt_image'  => $receiptImagePath,
                'status'         => 'pending',
                'notes'          => $this->studentPaymentNotes ?: 'Comprobante con imagen reportado por el estudiante.',
            ]
        );

        $this->studentPaymentImage = null;
        session()->flash('status', '✅ Comprobante e imagen del pago enviados correctamente. Una vez que la institución verifique y apruebe tu pago, se habilitará el examen.');
    }

    /**
     * Habilitar o deshabilitar si se muestran los puntos (Calificación Obtenida) al estudiante.
     */
    public function toggleShowScoreToStudent()
    {
        $user = Auth::user();
        if (!$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            return;
        }

        $this->quiz->update([
            'show_score_to_student' => !$this->quiz->show_score_to_student,
        ]);

        $this->refreshQuiz();
        $stateText = $this->quiz->show_score_to_student ? 'HABILITADO (el estudiante verá sus puntos)' : 'DESHABILITADO (puntaje oculto para el estudiante)';
        session()->flash('status', "👁️ Mostrar Calificación Obtenida (pts): {$stateText}.");
    }

    /**
     * Habilitar o deshabilitar que el estudiante vea las preguntas y respuestas al terminar el examen.
     */
    public function toggleShowReviewToStudent()
    {
        if (!$this->canManageQuiz()) {
            return;
        }

        $this->quiz->update([
            'show_review_to_student' => !($this->quiz->show_review_to_student ?? false),
        ]);

        $this->refreshQuiz();
        $stateText = $this->quiz->show_review_to_student
            ? __('HABILITADO (el estudiante podrá ver preguntas y respuestas al finalizar)')
            : __('DESHABILITADO (oculto al estudiante; visible solo para el administrador/docente)');
        session()->flash('status', "📋 " . __('Revisión de Preguntas/Respuestas:') . " {$stateText}.");
    }

    /**
     * Activar o desactivar protección Anti-Copia, Anti-Traducción y Expulsión al cambiar de ventana/IA.
     */
    public function toggleAntiCheatMode()
    {
        $user = Auth::user();
        if (!$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            return;
        }

        $this->quiz->update([
            'enable_anti_cheat' => !($this->quiz->enable_anti_cheat ?? true),
        ]);

        $this->refreshQuiz();
        $stateText = $this->quiz->enable_anti_cheat ? 'ACTIVADO (Bloquea copiado, traducción y expulsa si cambia de página)' : 'DESACTIVADO';
        session()->flash('status', "🛡️ Modo Anti-Copia / Anti-Traducción / Anti-IA: {$stateText}.");
    }

    /**
     * Expulsa automáticamente al estudiante del examen cuando minimiza el navegador
     * o cambia a otra pestaña/página/IA, guardando el registro para mostrarle el mensaje al reingresar.
     */
    public function expelStudentForInfraction(string $reason = 'Minimizar la ventana o cambiar a otra página/aplicación durante la evaluación')
    {
        $user = Auth::user();
        if ($user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            return;
        }

        if (!($this->quiz->enable_anti_cheat ?? true) || $this->isFinished || $this->requiresPayment || $this->needsRulesAcceptance || $this->isBlockedByAntiCheat) {
            return;
        }

        if ($this->attempt) {
            // Guardar el avance actual de respuestas antes de sacarlo del examen
            foreach ($this->quiz->questions as $question) {
                $rawAns = $this->userAnswers[$question->id] ?? null;
                if ($rawAns !== null && $rawAns !== '' && $rawAns !== []) {
                    $maxMark = (float) $question->pivot->max_mark;
                    $eval = $question->evaluateResponse($rawAns, $maxMark);

                    QuizAttemptAnswer::updateOrCreate(
                        [
                            'attempt_id'  => $this->attempt->id,
                            'question_id' => $question->id,
                        ],
                        [
                            'student_response' => ['response' => $rawAns],
                            'is_correct'       => $eval['is_correct'],
                            'score_awarded'    => $eval['score'],
                            'feedback'         => $eval['feedback'],
                        ]
                    );
                }
            }

            $this->attempt->update([
                'status'                   => 'blocked_anticheat',
                'expelled_count'           => ((int) $this->attempt->expelled_count) + 1,
                'last_expelled_reason'     => $reason,
                'last_expelled_at'         => now(),
                'pending_expulsion_notice' => true,
            ]);
        }

        $this->isBlockedByAntiCheat = true;
        $quizTitle = $this->quiz->activity?->title ?? 'el examen';
        session()->flash('error', __('🚨 Examen BLOQUEADO: Incumpliste las normas de Seguridad Anti-Copia en «:quiz» (:reason). Debes solicitar permiso al Administrador para poder retomarlo.', ['quiz' => $quizTitle, 'reason' => __($reason)]));
    }

    /**
     * Permite al Administrador/Docente desbloquear y autorizar a un estudiante bloqueado por infracción Anti-Copia
     * para que pueda retomar su examen.
     */
    public function authorizeBlockedStudent(int $attemptId)
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        $att = QuizAttempt::where('quiz_id', $this->quiz->id)->findOrFail($attemptId);
        $newReauthCount = ((int) $att->reauthorize_count) + 1;
        $att->update([
            'status'                   => 'in_progress',
            'reauthorize_count'        => $newReauthCount,
            'pending_expulsion_notice' => false,
            'last_expelled_reason'     => null,
        ]);

        session()->flash('status', __('🔓 Permiso concedido (Autorización #:count): El estudiante ya puede volver a ingresar y retomar el examen.', ['count' => $newReauthCount]));
    }

    /**
     * Habilitar o deshabilitar la descarga del Certificado de Reconocimiento por Excelencia
     * (el Admin lo activa una vez el estudiante haya sido felicitado en público).
     */
    public function toggleRecognitionDownload(int $attemptId)
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        $att = QuizAttempt::where('quiz_id', $this->quiz->id)->findOrFail($attemptId);
        $att->update([
            'recognition_download_enabled' => !$att->recognition_download_enabled,
        ]);

        $msg = $att->recognition_download_enabled
            ? __('🏆 Descarga de Certificado de Reconocimiento HABILITADA para el estudiante.')
            : __('🔒 Descarga de Certificado de Reconocimiento DESHABILITADA.');
        session()->flash('status', $msg);
    }

    /**
     * El estudiante confirma que leyó el mensaje informativo al reingresar al examen.
     */
    public function acknowledgeExpulsionNotice()
    {
        if ($this->attempt) {
            $this->attempt->update([
                'pending_expulsion_notice' => false,
            ]);
        }
        $this->showExpulsionNoticeModal = false;
    }

    /**
     * Abrir modal para borrar el intento de un estudiante y empezar de nuevo con justificación obligatoria
     * (EXCLUSIVO para Administradores y Docentes, nunca para el estudiante).
     */
    public function openResetAttemptModal(?int $targetUserId = null)
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }
        $currentUser = Auth::user();

        $this->resetTargetUserId = $targetUserId ?: $currentUser->id;
        $this->resetReasonCategory = 'caida_internet';
        $this->resetJustification = '';
        $this->showResetAttemptModal = true;
    }

    public function confirmResetAttempt()
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }
        $currentUser = Auth::user();

        $this->validate([
            'resetReasonCategory' => 'required|string',
            'resetJustification'  => 'required|string|min:10|max:1000',
        ], [
            'resetJustification.required' => 'Debes escribir la justificación del reinicio del examen.',
            'resetJustification.min'      => 'La justificación debe detallar lo ocurrido (mínimo 10 caracteres).',
        ]);

        $targetUserId = $this->resetTargetUserId ?: $currentUser->id;

        if (!$currentUser->isSoftwareOwner()) {
            $targetUser = \App\Models\User::where('institution_id', $currentUser->institution_id)->find($targetUserId);
            if (!$targetUser) {
                abort(403);
            }
        }

        $latestAttempt = QuizAttempt::where('quiz_id', $this->quiz->id)
            ->where('user_id', $targetUserId)
            ->latest()
            ->first();

        $course = $this->quiz->activity?->section?->course;

        // Guardar registro de auditoría con la justificación
        QuizAttemptResetLog::create([
            'institution_id'  => $course?->institution_id ?? $currentUser->institution_id,
            'quiz_id'         => $this->quiz->id,
            'user_id'         => $targetUserId,
            'reset_by'        => $currentUser->id,
            'reason_category' => $this->resetReasonCategory,
            'justification'   => trim($this->resetJustification),
            'previous_score'  => $latestAttempt?->total_score,
            'previous_status' => $latestAttempt?->status,
        ]);

        // Eliminar los intentos previos de este estudiante en este examen para que empiece desde cero
        $attemptsToDelete = QuizAttempt::where('quiz_id', $this->quiz->id)
            ->where('user_id', $targetUserId)
            ->get();

        foreach ($attemptsToDelete as $att) {
            QuizAttemptAnswer::where('attempt_id', $att->id)->delete();
            $att->delete();
        }

        $this->showResetAttemptModal = false;

        // Si el que reinició es el propio usuario que está en la pantalla del examen, iniciar nuevo intento limpio
        if ($targetUserId === $currentUser->id) {
            $this->attempt = null;
            $this->isFinished = false;
            $this->score = null;
            $this->userAnswers = [];
            $this->questionResults = [];
            $this->startNewAttempt();
            session()->flash('status', '🔄 Tu intento anterior fue borrado bajo justificación registrada. Has iniciado un nuevo intento con el temporizador completo.');
        } else {
            session()->flash('status', '✅ Se borró el intento del estudiante y quedó registrada la justificación. El alumno ya puede empezar el examen desde cero.');
        }
    }

    protected function canManageQuiz(): bool
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            return false;
        }
        $course = $this->quiz->activity?->section?->course;
        if (!$user->isSoftwareOwner() && $course && $course->institution_id !== $user->institution_id) {
            return false;
        }
        return true;
    }

    public function startNewAttempt()
    {
        $user = Auth::user();
        if (!$user->hasRole(['super_admin', 'admin', 'teacher', 'manager']) && !$this->quiz->hasStudentPaid($user->id)) {
            $this->requiresPayment = true;
            return;
        }

        $prevAttemptsCount = QuizAttempt::where('quiz_id', $this->quiz->id)
            ->where('user_id', $user->id)
            ->count();

        $this->attempt = QuizAttempt::create([
            'quiz_id' => $this->quiz->id,
            'user_id' => $user->id,
            'attempt_number' => $prevAttemptsCount + 1,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $this->isFinished = false;
        $this->score = null;
        $this->userAnswers = [];
        $this->questionResults = [];
        $this->initAnswerContainers();
        $this->calculateRemainingSeconds();
    }

    public function toggleManageQuestions()
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        $this->isManagingQuestions = !$this->isManagingQuestions;
        $this->refreshQuiz();
        if (!$this->isManagingQuestions && !$this->attempt) {
            $this->startNewAttempt();
        }
    }

    public function addExamPart()
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        $nextNum = count($this->partsConfig) + 1;
        $this->partsConfig[] = [
            'number' => $nextNum,
            'title' => "Parte {$nextNum}",
            'description' => '',
            'target_questions' => 5,
        ];
        $this->savePartsConfig();
    }

    public function removeExamPart(int $index)
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        if (count($this->partsConfig) <= 1) {
            return;
        }
        unset($this->partsConfig[$index]);
        $this->partsConfig = array_values($this->partsConfig);
        foreach ($this->partsConfig as $i => &$p) {
            $p['number'] = $i + 1;
        }
        $this->savePartsConfig();
    }

    public function savePartsConfig()
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        $this->quiz->update(['parts_config' => $this->partsConfig]);
        session()->flash('status', '✅ Estructura de partes del examen actualizada.');
    }

    public function setCorrectOption(string $optId)
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        if ($this->multipleAnswersAllowed) {
            foreach ($this->newOptions as &$opt) {
                if ($opt['id'] === $optId) {
                    $opt['is_correct'] = !$opt['is_correct'];
                }
            }
        } else {
            foreach ($this->newOptions as &$opt) {
                $opt['is_correct'] = ($opt['id'] === $optId);
            }
        }
    }

    public function updatedNewQuestionType($value)
    {
        if (!$this->canManageQuiz()) {
            return;
        }

        if ($value !== 'cloze' && preg_match('/\{1:(MULTICHOICE|SHORTANSWER|NUMERICAL):[^}]+\}/i', $this->newQuestionText)) {
            $cleaned = preg_replace('/\s*\{1:(MULTICHOICE|SHORTANSWER|NUMERICAL):[^}]+\}\s*/i', ' ', $this->newQuestionText);
            $this->newQuestionText = trim((string) $cleaned);
            $this->dispatch('summernote-set', model: 'newQuestionText', content: $this->newQuestionText);
        }

        if ($value === 'true_false') {
            $this->newOptions = [
                ['id' => 'true',  'text' => 'Verdadero', 'is_correct' => true,  'feedback' => '', 'image' => ''],
                ['id' => 'false', 'text' => 'Falso',     'is_correct' => false, 'feedback' => '', 'image' => ''],
            ];
            $this->optionImageUploads = [];
        } elseif ($value === 'multiple_choice' && (count($this->newOptions) < 2 || ($this->newOptions[0]['id'] ?? '') === 'true')) {
            $this->newOptions = [
                ['id' => 'a', 'text' => '', 'is_correct' => true,  'feedback' => '', 'image' => ''],
                ['id' => 'b', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
                ['id' => 'c', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
                ['id' => 'd', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
            ];
            $this->optionImageUploads = [];
        } elseif ($value === 'description') {
            $this->newQuestionPoints = '0';
        }
    }

    public function insertQuickClozeSnippet(string $snippetType)
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }
        $snippet = match ($snippetType) {
            'multichoice' => ' {1:MULTICHOICE:=Respuesta Correcta~Opción Incorrecta 1~Opción Incorrecta 2} ',
            'shortanswer' => ' {1:SHORTANSWER:=París} ',
            'numerical'   => ' {1:NUMERICAL:=10:0.5} ',
            default       => ' {1:SHORTANSWER:=Respuesta} ',
        };
        $this->newQuestionText .= $snippet;
        $this->dispatch('summernote-append', model: 'newQuestionText', snippet: $snippet);
    }

    public function addQuickMcOption()
    {
        $letters = range('a', 'z');
        $nextId = $letters[count($this->newOptions)] ?? ('opt_' . (count($this->newOptions) + 1));
        $this->newOptions[] = ['id' => $nextId, 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''];
    }

    public function removeQuickOptionImage(int $index)
    {
        if (isset($this->newOptions[$index])) {
            $this->newOptions[$index]['image'] = '';
        }
        unset($this->optionImageUploads[$index]);
    }

    public function editQuestion(int $questionId)
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        $q = $this->quiz->questions()->where('questions.id', $questionId)->firstOrFail();
        $this->editingQuestionId = $q->id;
        $this->selectedPartNumber = (int) ($q->pivot->part_number ?? 1);
        $this->newQuestionType = $q->type;
        $this->newQuestionPoints = (string) ($q->pivot->max_mark ?? $q->default_mark ?? 2);
        $this->newQuestionText = $q->question_text ?? '';
        $this->newGeneralFeedback = $q->general_feedback ?? '';
        $this->newQuestionVideoUrl = $q->video_url ?? '';
        $this->newQuestionVideoUpload = null;
        $this->newQuestionRequireVideoWatch = !empty($q->video_url) ? (bool) ($q->require_video_watch ?? false) : true;

        $opts = $q->options ?? [];
        if ($q->type === 'multiple_choice' || $q->type === 'true_false') {
            $this->multipleAnswersAllowed = !empty($opts['multiple_answers']);
            $this->questionShuffleAnswers = is_array($opts) && array_key_exists('shuffle_answers', $opts)
                ? (bool) $opts['shuffle_answers']
                : (bool) ($this->quiz->shuffle_answers ?? true);
            $choices = isset($opts['choices']) ? $opts['choices'] : $opts;
            $this->newOptions = is_array($choices) && count($choices) >= 2
                ? array_values(array_map(fn($c, $i) => [
                    'id'         => $c['id'] ?? chr(97 + $i),
                    'text'       => (string) ($c['text'] ?? ''),
                    'is_correct' => (bool) ($c['is_correct'] ?? false),
                    'feedback'   => (string) ($c['feedback'] ?? ''),
                    'image'      => (string) ($c['image'] ?? ''),
                ], $choices, array_keys($choices)))
                : [
                    ['id' => 'a', 'text' => '', 'is_correct' => true,  'feedback' => '', 'image' => ''],
                    ['id' => 'b', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
                    ['id' => 'c', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
                    ['id' => 'd', 'text' => '', 'is_correct' => false, 'feedback' => '', 'image' => ''],
                ];
            $this->optionImageUploads = [];
        } elseif ($q->type === 'short_answer') {
            $this->shortAnswers = !empty($opts['answers']) ? array_values($opts['answers']) : [['text' => '', 'grade_fraction' => 100, 'feedback' => '']];
        } elseif ($q->type === 'numerical') {
            $this->numericalAnswer = (string) ($opts['answer'] ?? '');
            $this->numericalTolerance = (string) ($opts['tolerance'] ?? '0.05');
            $this->numericalUnit = (string) ($opts['unit'] ?? '');
        } elseif ($q->type === 'calculated') {
            $this->calculatedFormula = (string) ($opts['formula'] ?? '{a} + {b}');
            $this->calculatedTolerance = (string) ($opts['tolerance'] ?? '0.1');
        } elseif ($q->type === 'matching' || $q->type === 'random_short_answer_matching') {
            $this->questionShuffleAnswers = is_array($opts) && array_key_exists('shuffle_answers', $opts)
                ? (bool) $opts['shuffle_answers']
                : (bool) ($this->quiz->shuffle_answers ?? true);
            $this->matchingPairs = !empty($opts['pairs']) ? array_values($opts['pairs']) : [
                ['stem' => '', 'answer' => ''],
                ['stem' => '', 'answer' => ''],
                ['stem' => '', 'answer' => ''],
            ];
            $this->matchingDistractors = !empty($opts['distractors']) ? array_values($opts['distractors']) : [];
            $this->matchingExtraStems  = !empty($opts['extra_stems']) ? array_values($opts['extra_stems']) : [];
        }

        $this->dispatch('summernote-set', model: 'newQuestionText', content: $this->newQuestionText);
        $this->dispatch('summernote-set', model: 'newGeneralFeedback', content: $this->newGeneralFeedback);
    }

    public function addQuickMatchingPair()
    {
        $this->matchingPairs[] = ['stem' => '', 'answer' => ''];
    }

    public function removeQuickMatchingPair(int $idx)
    {
        if (count($this->matchingPairs) <= 1) return;
        unset($this->matchingPairs[$idx]);
        $this->matchingPairs = array_values($this->matchingPairs);
    }

    public function addQuickMatchingDistractor()
    {
        $this->matchingDistractors[] = '';
    }

    public function removeQuickMatchingDistractor(int $idx)
    {
        unset($this->matchingDistractors[$idx]);
        $this->matchingDistractors = array_values($this->matchingDistractors);
    }

    public function addQuickMatchingExtraStem()
    {
        $this->matchingExtraStems[] = '';
    }

    public function removeQuickMatchingExtraStem(int $idx)
    {
        unset($this->matchingExtraStems[$idx]);
        $this->matchingExtraStems = array_values($this->matchingExtraStems);
    }

    public function cancelEditQuestion()
    {
        $this->editingQuestionId = null;
        $this->newQuestionText = '';
        $this->newGeneralFeedback = '';
        $this->newQuestionVideoUrl = '';
        $this->newQuestionVideoUpload = null;
        $this->newQuestionRequireVideoWatch = true;
        $this->newQuestionType = 'multiple_choice';
        $this->newQuestionPoints = '2';
        $this->multipleAnswersAllowed = false;
        $this->newOptions = [
            ['id' => 'a', 'text' => '', 'is_correct' => true,  'feedback' => ''],
            ['id' => 'b', 'text' => '', 'is_correct' => false, 'feedback' => ''],
            ['id' => 'c', 'text' => '', 'is_correct' => false, 'feedback' => ''],
            ['id' => 'd', 'text' => '', 'is_correct' => false, 'feedback' => ''],
        ];
        $this->dispatch('summernote-reset');
    }

    public function addQuestion()
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        $cleanText = trim(strip_tags($this->newQuestionText, '<img>'));
        if (empty($cleanText)) {
            $this->addError('newQuestionText', 'El enunciado de la pregunta es obligatorio.');
            return;
        }

        $courseId = $this->quiz->activity?->section?->course_id;
        $category = QuestionCategory::firstOrCreate(
            ['course_id' => $courseId, 'name' => 'Categoría General'],
            ['info' => 'Banco de preguntas del curso']
        );

        $points = $this->newQuestionType === 'description' ? 0.0 : max(0.5, (float) $this->newQuestionPoints);
        $payloadOptions = [];
        $finalQuestionText = $this->newQuestionText;

        if ($this->newQuestionType !== 'cloze' && preg_match('/\{1:(MULTICHOICE|SHORTANSWER|NUMERICAL):[^}]+\}/i', $finalQuestionText)) {
            $finalQuestionText = trim((string) preg_replace('/\s*\{1:(MULTICHOICE|SHORTANSWER|NUMERICAL):[^}]+\}\s*/i', ' ', $finalQuestionText));
        }

        if ($this->newQuestionType === 'multiple_choice' || $this->newQuestionType === 'true_false') {
            $instIdOpt = $this->quiz->activity?->section?->course?->institution_id ?? auth()->user()?->institution_id;
            $optFolder = \App\Support\InstitutionStorageManager::baseFolder(null, $instIdOpt) . '/quiz_options';
            foreach ($this->newOptions as $idx => &$optRow) {
                if (!empty($this->optionImageUploads[$idx])) {
                    $this->validate(["optionImageUploads.{$idx}" => 'image|mimes:jpg,jpeg,png,gif,webp|max:5120']);
                    $storedOptImg = $this->optionImageUploads[$idx]->store($optFolder, 'public');
                    $optRow['image'] = '/storage/' . $storedOptImg;
                } elseif (!isset($optRow['image'])) {
                    $optRow['image'] = '';
                }
            }
            unset($optRow);

            $filteredOptions = array_values(array_filter(
                $this->newOptions,
                fn($o) => !empty(trim((string) ($o['text'] ?? ''))) || !empty(trim((string) ($o['image'] ?? '')))
            ));
            if (count($filteredOptions) < 2) {
                $this->addError('newQuestionText', 'Ingresa al menos 2 opciones (texto o imagen).');
                return;
            }
            $payloadOptions = $this->newQuestionType === 'multiple_choice'
                ? [
                    'multiple_answers' => $this->multipleAnswersAllowed,
                    'shuffle_answers'  => (bool) $this->questionShuffleAnswers,
                    'choices'          => $filteredOptions,
                ]
                : $filteredOptions;
        } elseif ($this->newQuestionType === 'short_answer') {
            $validAnswers = array_values(array_filter($this->shortAnswers, fn($a) => !empty(trim($a['text']))));
            if (empty($validAnswers)) {
                $this->addError('newQuestionText', 'Ingresa al menos una respuesta corta aceptada.');
                return;
            }
            $payloadOptions = ['answers' => $validAnswers];
        } elseif ($this->newQuestionType === 'numerical') {
            $payloadOptions = [
                'answer' => (float) str_replace(',', '.', $this->numericalAnswer ?: '0'),
                'tolerance' => abs((float) str_replace(',', '.', $this->numericalTolerance ?: '0')),
                'unit' => trim($this->numericalUnit),
            ];
        } elseif ($this->newQuestionType === 'calculated') {
            $sampleVars = ['a' => rand(2, 15), 'b' => rand(3, 20)];
            foreach ($sampleVars as $k => $v) {
                $finalQuestionText = str_replace('{' . $k . '}', '<strong>' . $v . '</strong>', $finalQuestionText);
            }
            $computed = Question::evaluateMathFormula($this->calculatedFormula, $sampleVars) ?? 0.0;
            $payloadOptions = [
                'formula' => $this->calculatedFormula,
                'sample_values' => $sampleVars,
                'computed_answer' => $computed,
                'tolerance' => abs((float) str_replace(',', '.', $this->calculatedTolerance ?: '0.1')),
            ];
        } elseif ($this->newQuestionType === 'matching' || $this->newQuestionType === 'random_short_answer_matching') {
            $validPairs = array_values(array_filter($this->matchingPairs, fn($p) => !empty(trim($p['stem'] ?? '')) && !empty(trim($p['answer'] ?? ''))));
            $validDistractors = array_values(array_filter(array_map('trim', $this->matchingDistractors), fn($d) => $d !== ''));
            $validExtraStems = array_values(array_filter(array_map('trim', $this->matchingExtraStems), fn($s) => $s !== ''));
            $payloadOptions = [
                'pairs'           => $validPairs,
                'distractors'     => $validDistractors,
                'extra_stems'     => $validExtraStems,
                'shuffle_answers' => (bool) $this->questionShuffleAnswers,
            ];
        } elseif ($this->newQuestionType === 'cloze') {
            $payloadOptions = ['is_cloze' => true];
        } elseif ($this->newQuestionType === 'essay') {
            $payloadOptions = ['response_lines' => 10, 'auto_full_credit_on_submit' => true];
        } elseif ($this->newQuestionType === 'description') {
            $payloadOptions = ['is_information_only' => true];
        }

        $ketTypes = ['multiple_choice', 'true_false', 'matching', 'cloze'];
        if (in_array($this->newQuestionType, $ketTypes, true) && $this->keepOptionsForNext && trim($this->ketSubQuestion) !== '') {
            $subQHtml = '<div style="margin-top:12px;padding:10px 14px;border-left:4px solid #4f46e5;background:#eef2ff;border-radius:8px;font-weight:700;color:#1e1b4b;">'
                . nl2br(e(trim($this->ketSubQuestion)))
                . '</div>';
            $finalQuestionText = $finalQuestionText . $subQHtml;
        }

        $plainTitle = (in_array($this->newQuestionType, $ketTypes, true) && $this->keepOptionsForNext && trim($this->ketSubQuestion) !== '')
            ? trim($this->ketSubQuestion)
            : (trim(strip_tags($finalQuestionText)) ?: 'Pregunta ' . strtoupper($this->newQuestionType));

        $partObj = collect($this->partsConfig)->firstWhere('number', (int) $this->selectedPartNumber);
        $partTitle = $partObj['title'] ?? ('Parte ' . $this->selectedPartNumber);

        $videoUrl = trim($this->newQuestionVideoUrl) ?: null;
        if ($this->newQuestionVideoUpload) {
            $this->validate([
                'newQuestionVideoUpload' => 'file|mimes:mp4,webm,ogg|max:51200',
            ]);
            $instId = $this->quiz->course?->institution_id ?? auth()->user()?->institution_id;
            $baseFolder = \App\Support\InstitutionStorageManager::baseFolder(null, $instId);
            $path = $this->newQuestionVideoUpload->store($baseFolder . '/videos', 'public');
            $videoUrl = '/storage/' . ltrim($path, '/');
        }

        if ($this->editingQuestionId) {
            $question = Question::findOrFail($this->editingQuestionId);
            $question->update([
                'name'             => mb_substr($plainTitle, 0, 50),
                'question_text'    => $finalQuestionText,
                'type'             => $this->newQuestionType,
                'default_mark'     => $points,
                'general_feedback' => $this->newGeneralFeedback ?: null,
                'video_url'        => $videoUrl,
                'require_video_watch' => $videoUrl ? (bool) $this->newQuestionRequireVideoWatch : false,
                'options'          => $payloadOptions,
            ]);

            $this->quiz->questions()->updateExistingPivot($question->id, [
                'max_mark'    => $points,
                'part_number' => (int) $this->selectedPartNumber,
                'part_title'  => $partTitle,
            ]);

            $this->editingQuestionId = null;
            $this->newQuestionText = '';
            $this->newGeneralFeedback = '';
            $this->newQuestionVideoUrl = '';
            $this->newQuestionVideoUpload = null;
            $this->newQuestionRequireVideoWatch = true;
            $this->matchingDistractors = [];
            $this->dispatch('summernote-reset');
            $this->refreshQuiz();
            session()->flash('status', "✅ Pregunta actualizada correctamente en '{$partTitle}'.");
            return;
        }

        $question = Question::create([
            'category_id'      => $category->id,
            'name'             => mb_substr($plainTitle, 0, 50),
            'question_text'    => $finalQuestionText,
            'type'             => $this->newQuestionType,
            'default_mark'     => $points,
            'general_feedback' => $this->newGeneralFeedback ?: null,
            'video_url'        => $videoUrl,
            'require_video_watch' => $videoUrl ? (bool) $this->newQuestionRequireVideoWatch : false,
            'options'          => $payloadOptions,
        ]);

        $nextOrder = $this->quiz->questions()->count() + 1;
        $this->quiz->questions()->attach($question->id, [
            'order'       => $nextOrder,
            'max_mark'    => $points,
            'part_number' => (int) $this->selectedPartNumber,
            'part_title'  => $partTitle,
        ]);

        if (in_array($this->newQuestionType, ['multiple_choice', 'true_false', 'matching', 'cloze'], true) && $this->keepOptionsForNext) {
            $this->ketSubQuestion = '';
            $this->newGeneralFeedback = '';
            $this->optionImageUploads = [];
            $this->dispatch('summernote-set', model: 'newGeneralFeedback', content: '');
            $this->dispatch('summernote-set', model: 'newQuestionText', content: $this->newQuestionText);
            $this->refreshQuiz();
            session()->flash('status', "✅ Pregunta guardada (Modo KET A2: imagen, instrucciones y opciones conservadas — escribe la siguiente pregunta).");
            return;
        }

        $this->newQuestionText = '';
        $this->ketSubQuestion = '';
        $this->newGeneralFeedback = '';
        $this->newQuestionVideoUrl = '';
        $this->newQuestionVideoUpload = null;
        $this->newQuestionRequireVideoWatch = true;
        $this->optionImageUploads = [];
        $this->matchingDistractors = [];
        $this->dispatch('summernote-reset');
        $this->refreshQuiz();
        session()->flash('status', "✅ Pregunta ({$question->type_label}) agregada a '{$partTitle}'.");
    }

    public function openSubmitConfirmModal()
    {
        if ($this->isFinished || $this->isBlockedByAntiCheat) {
            return;
        }

        // Validar respuestas obligatorias de la parte actual (incluyendo 1 sola pregunta Cloze o Respuesta Corta)
        if (!$this->canManageQuiz()) {
            $this->partValidationError = '';
            $error = $this->validateCurrentPartAnswers();
            if ($error !== null) {
                $this->partValidationError = $error;
                return;
            }
        }

        $this->showSubmitConfirmModal = true;
    }

    public function confirmFinalSubmit()
    {
        $this->showSubmitConfirmModal = false;
        $this->finishQuiz(true); // Envío definitivo: cierra totalmente el examen sin más intentos
    }

    public function removeQuestion(int $questionId)
    {
        if (!$this->canManageQuiz()) {
            abort(403);
        }

        $this->quiz->questions()->detach($questionId);
        $this->refreshQuiz();
        session()->flash('status', 'Pregunta removida del cuestionario.');
    }

    public function finishQuiz(bool $fromTimeout = false)
    {
        $user = Auth::user();
        if (!$this->canManageQuiz() && !$this->quiz->hasStudentPaid($user->id)) {
            $this->requiresPayment = true;
            return;
        }

        // Si el intento ya estaba cerrado por tiempo expirado, no permitir recalificar desde el cliente
        if ($this->attempt && $this->attempt->status === 'finished' && $this->isTimeExpired && !$fromTimeout) {
            return;
        }

        if (!$this->attempt) {
            $this->startNewAttempt();
        }

        $this->calculateRemainingSeconds();
        if ($fromTimeout || $this->remainingSeconds <= 0) {
            $this->remainingSeconds = 0;
            $this->isTimeExpired = true;
        }

        $totalScore = 0.0;
        $this->questionResults = [];

        foreach ($this->quiz->questions as $question) {
            $rawAns = $this->userAnswers[$question->id] ?? null;
            $maxMark = (float) $question->pivot->max_mark;

            $eval = $question->evaluateResponse($rawAns, $maxMark);

            QuizAttemptAnswer::updateOrCreate(
                [
                    'attempt_id'  => $this->attempt->id,
                    'question_id' => $question->id,
                ],
                [
                    'student_response' => ['response' => $rawAns],
                    'is_correct'       => $eval['is_correct'],
                    'score_awarded'    => $eval['score'],
                    'feedback'         => $eval['feedback'],
                ]
            );

            $this->questionResults[$question->id] = $eval;
            $totalScore += (float) $eval['score'];
        }

        $this->attempt->load(['user', 'quiz.activity.section.course', 'quiz.questions', 'answers']);
        $snapshot = $this->attempt->buildHistoricalSnapshotData();

        $this->attempt->update(array_merge($snapshot, [
            'status'      => 'finished',
            'finished_at' => now(),
            'total_score' => $totalScore,
        ]));

        $this->score = $totalScore;
        $this->isFinished = true;
        $this->isTimeExpired = true;
        $this->remainingSeconds = 0;
    }

    protected function refreshQuiz()
    {
        $this->quiz = Quiz::with(['questions', 'activity.section.course'])->findOrFail($this->quiz->id);
        $this->initAnswerContainers();
    }

    public function render()
    {
        $user = Auth::user();
        $canManage = $user->hasRole(['super_admin', 'admin', 'teacher', 'manager']);

        $allAttempts = $canManage
            ? QuizAttempt::with('user')->where('quiz_id', $this->quiz->id)->latest()->get()
            : collect();

        $resetLogs = $canManage
            ? QuizAttemptResetLog::with(['student', 'resetByUser'])->where('quiz_id', $this->quiz->id)->latest()->get()
            : collect();

        return view('livewire.quiz-take', [
            'canManage'    => $canManage,
            'user'         => $user,
            'moodleTypes'  => Question::moodleTypes(),
            'resetReasons' => QuizAttemptResetLog::REASONS,
            'allAttempts'  => $allAttempts,
            'resetLogs'    => $resetLogs,
        ]);
    }
}
