@php
    $antiCheatActive = ($quiz->enable_anti_cheat ?? true) && !$canManage;
@endphp

<div class="max-w-5xl mx-auto space-y-6 {{ ($quiz->enable_anti_cheat ?? true) ? 'notranslate select-none' : '' }}"
     @if($quiz->enable_anti_cheat ?? true) translate="no" @endif
     x-data="{
        antiCheat: {{ $antiCheatActive ? 'true' : 'false' }},
        isTakingExam: {{ (!$canManage && !$isFinished && !$requiresPayment && !$isManagingQuestions && !$needsRulesAcceptance && !$isBlockedByAntiCheat) ? 'true' : 'false' }},
        copyWarningToast: false,
        copyWarningMsg: '',
        expelling: false,
        listenersAttached: false,
        showCopyWarning(msg) {
            this.copyWarningMsg = msg;
            this.copyWarningToast = true;
            setTimeout(() => { this.copyWarningToast = false; }, 3500);
        },
        syncExamState() {
            // Leer estado real desde Livewire para que al aceptar reglas o reiniciar intento se active de inmediato
            const finished = Boolean($wire.get('isFinished'));
            const reqPay = Boolean($wire.get('requiresPayment'));
            const managing = Boolean($wire.get('isManagingQuestions'));
            const needsRules = Boolean($wire.get('needsRulesAcceptance'));
            const blocked = Boolean($wire.get('isBlockedByAntiCheat'));
            this.isTakingExam = this.antiCheat && !finished && !reqPay && !managing && !needsRules && !blocked;
            if (this.isTakingExam) {
                this.expelling = false;
            }
        },
        initAntiCheat() {
            // 1. Bloquear traducción automática del navegador (Google Translate / Chrome / Edge)
            if ({{ ($quiz->enable_anti_cheat ?? true) ? 'true' : 'false' }}) {
                document.documentElement.setAttribute('translate', 'no');
                document.documentElement.classList.add('notranslate');
                if (!document.querySelector('meta[name=google][content=notranslate]')) {
                    const meta = document.createElement('meta');
                    meta.name = 'google';
                    meta.content = 'notranslate';
                    document.head.appendChild(meta);
                }
            }

            if (!this.antiCheat || this.listenersAttached) return;
            this.listenersAttached = true;

            // Escuchar cuando el estudiante acepta las reglas e inicia el examen sin recargar la página
            window.addEventListener('exam-started-anticheat', () => {
                this.isTakingExam = true;
                this.expelling = false;
                try { history.pushState(null, '', window.location.href); } catch (e) {}
            });

            // Scroll suave al inicio al cambiar a la siguiente parte del examen
            window.addEventListener('scroll-to-top', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            // Impedir regresar atrás con el botón del navegador mientras el examen está en curso
            try { history.pushState(null, '', window.location.href); } catch (e) {}
            window.addEventListener('popstate', () => {
                this.syncExamState();
                if (this.isTakingExam) {
                    try { history.pushState(null, '', window.location.href); } catch (e) {}
                }
            });

            // Advertir si intenta cerrar o recargar la pestaña durante el examen
            window.addEventListener('beforeunload', (e) => {
                this.syncExamState();
                if (this.isTakingExam && !this.expelling) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            // 2. Detectar si el estudiante minimiza el navegador o cambia a otra pestaña/página
            document.addEventListener('visibilitychange', () => {
                this.syncExamState();
                if (document.hidden && this.antiCheat && this.isTakingExam && !this.expelling) {
                    this.expelling = true;
                    $wire.expelStudentForInfraction('Minimizaste el navegador o cambiaste a otra pestaña/página web durante el examen.');
                }
            });

            // 3. Detectar si el estudiante cambia a otra ventana o aplicación (ej. IA, navegador paralelo, Alt+Tab)
            window.addEventListener('blur', () => {
                setTimeout(() => {
                    this.syncExamState();
                    const activeTag = document.activeElement ? document.activeElement.tagName : '';
                    if (activeTag === 'IFRAME' || activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT') return;
                    if (!document.hasFocus() && this.antiCheat && this.isTakingExam && !this.expelling) {
                        this.expelling = true;
                        $wire.expelStudentForInfraction('Saliste de la ventana del examen o abriste otra aplicación externa.');
                    }
                }, 150);
            });
        }
     }"
     x-init="initAntiCheat()"
     @if($antiCheatActive)
         @contextmenu.prevent
         @copy.prevent
         @cut.prevent
         @paste.prevent
         @dragstart.prevent
         @keydown.window="
            if ((event.ctrlKey || event.metaKey) && ['c','C','x','X','v','V','u','U','s','S','p','P'].includes(event.key)) {
                event.preventDefault();
            }
            if (event.key === 'F12' || (event.ctrlKey && event.shiftKey && ['I','i','J','j','C','c'].includes(event.key))) {
                event.preventDefault();
            }
         "
     @endif
>
    @php
        $plannedTotal = collect($partsConfig)->sum(fn($p) => (int) ($p['target_questions'] ?? 0));
        $loadedTotal  = $quiz->questions->count();
        $totalPoints  = $quiz->questions->sum('pivot.max_mark');
    @endphp

    <!-- Encabezado del Cuestionario -->
    <div class="rounded-2xl bg-white shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
        <div class="p-6">
            {{-- Etiquetas de estado superiores --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                    📝 Evaluación Cronometrada por Partes
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                    ⏱️ Límite: {{ $quiz->time_limit_minutes }} minutos
                </span>
                @if($quiz->is_paid && $quiz->price > 0)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold text-emerald-800">
                        💲 Valor del Examen: ${{ number_format($quiz->price, 0, ',', '.') }}
                    </span>
                @endif
            </div>

            {{-- Título y Descripción a ancho completo --}}
            <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                {{ $quiz->activity->title ?? 'Evaluación del Curso' }}
            </h1>
            @if($quiz->activity?->description)
                <div class="mt-1.5 text-sm text-gray-600 dark:text-gray-300 rich-content leading-relaxed">
                    {!! $quiz->activity->description !!}
                </div>
            @endif

            {{-- Resumen de Partes del Examen (Horizontal y Bien Distribuido) --}}
            <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                @foreach($partsConfig as $part)
                    @php
                        $pCount = $quiz->questions->where('pivot.part_number', (int) $part['number'])->count();
                    @endphp
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 border border-gray-200/80 px-3 py-1.5 font-semibold text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                        🧩 {{ $part['title'] }}: <strong class="text-gray-900 dark:text-white">{{ $pCount }}/{{ $part['target_questions'] }} preg.</strong>
                    </span>
                @endforeach
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-1.5 font-extrabold text-white shadow-sm">
                    🎯 Total: {{ $loadedTotal }} preguntas ({{ $totalPoints }} pts)
                </span>
            </div>
        </div>

        {{-- Barra Inferior de Gestión Exclusiva para Docente / Administrador --}}
        @if($canManage)
            <div class="border-t border-gray-100 bg-gray-50/80 px-6 py-3.5 dark:border-gray-700 dark:bg-gray-900/50 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div class="flex items-center gap-2 text-xs font-bold text-gray-500 dark:text-gray-400">
                    <span>🎛️ Controles del Docente / Administrador</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="toggleAntiCheatMode"
                        class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-extrabold transition {{ ($quiz->enable_anti_cheat ?? true) ? 'border-rose-300 bg-rose-50 text-rose-800 hover:bg-rose-100' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-100' }}"
                        title="Activar o desactivar restricción de copiado, traducción y expulsión al cambiar de ventana">
                        {{ ($quiz->enable_anti_cheat ?? true) ? '🛡️ Anti-Copia/IA: SÍ' : '🛡️ Anti-Copia/IA: NO' }}
                    </button>

                    <button type="button" wire:click="toggleShowScoreToStudent"
                        class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-extrabold transition {{ $quiz->show_score_to_student ? 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100' }}"
                        title="Habilitar o deshabilitar que el estudiante vea los puntos obtenidos">
                        {{ $quiz->show_score_to_student ? '👁️ Mostrar Pts al Alumno: SÍ' : '🙈 Mostrar Pts al Alumno: NO' }}
                    </button>

                    <button type="button" wire:click="toggleShowReviewToStudent"
                        class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-extrabold transition {{ ($quiz->show_review_to_student ?? false) ? 'border-indigo-300 bg-indigo-50 text-indigo-800 hover:bg-indigo-100' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-100' }}"
                        title="{{ __('Permitir o no que el estudiante vea las preguntas y respuestas al terminar el examen') }}">
                        {{ ($quiz->show_review_to_student ?? false) ? '📋 ' . __('Ver Preguntas/Resp. al Final: SÍ') : '📋 ' . __('Ver Preguntas/Resp. al Final: NO') }}
                    </button>

                    <button type="button" wire:click="$set('showAttemptsAuditModal', true)"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-purple-300 bg-purple-50 px-3 py-2 text-xs font-extrabold text-purple-800 hover:bg-purple-100 transition">
                        🔄 Intentos / Contingencias ({{ $allAttempts->count() }})
                    </button>

                    <a href="{{ route('admin.quizzes') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-300 bg-indigo-50 px-3.5 py-2 text-xs font-bold text-indigo-700 hover:bg-indigo-100 transition dark:bg-indigo-950/40 dark:text-indigo-300">
                        🛠️ Gestor Completo
                    </a>

                    <button 
                        wire:click="toggleManageQuestions" 
                        class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold shadow-sm transition {{ $isManagingQuestions ? 'bg-indigo-600 text-white' : 'bg-gray-900 text-white hover:bg-gray-800 dark:bg-gray-700 dark:text-gray-200' }}">
                        {{ $isManagingQuestions ? '👁️ Volver al Modo Examen' : '⚙️ Edición Rápida' }}
                    </button>
                </div>
            </div>
        @endif
    </div>

    @if (session()->has('status'))
        <div class="rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <!-- ==================================================== -->
    <!-- MODO EDICIÓN RÁPIDA EN EL PROPIO EXAMEN              -->
    <!-- ==================================================== -->
    @if($isManagingQuestions)
        <div class="space-y-6">
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ $editingQuestionId ? '✏️ Editando Pregunta #' . $editingQuestionId : '➕ Añadir Pregunta (10 Tipos de Evaluación)' }}
                    </h3>
                    @if($editingQuestionId)
                        <button type="button" wire:click="cancelEditQuestion"
                            class="rounded-xl border border-gray-300 bg-gray-50 px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100">
                            ✕ Cancelar Edición
                        </button>
                    @endif
                </div>

                {{-- Selector Visual de los 10 Tipos --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 mb-4">
                    @foreach($moodleTypes as $typeKey => $meta)
                        <button type="button"
                            wire:click="$set('newQuestionType', '{{ $typeKey }}')"
                            class="flex flex-col items-center justify-center rounded-xl border-2 p-2.5 text-center transition
                                {{ $newQuestionType === $typeKey
                                    ? 'border-indigo-600 bg-indigo-50 text-indigo-800 shadow-sm dark:bg-indigo-950/60 dark:border-indigo-400 dark:text-indigo-200'
                                    : 'border-gray-200 hover:border-indigo-300 text-gray-600 dark:border-gray-700 dark:text-gray-300' }}">
                            <span class="text-xl">{{ $meta['icon'] }}</span>
                            <span class="mt-1 text-[11px] font-bold leading-tight">{{ $meta['badge'] }}</span>
                        </button>
                    @endforeach
                </div>

                @error('newQuestionText') <div class="mb-3 rounded-xl bg-red-50 p-3 text-xs font-bold text-red-700">{{ $message }}</div> @enderror

                <form wire:submit.prevent="addQuestion" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Asignar a la Parte del Examen *</label>
                            <select wire:model.live="selectedPartNumber"
                                class="mt-1 w-full rounded-xl border border-indigo-300 bg-indigo-50/50 px-3 py-2 text-sm font-bold text-indigo-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                @foreach($partsConfig as $part)
                                    <option value="{{ $part['number'] }}">{{ $part['title'] }} (Meta: {{ $part['target_questions'] }} preg.)</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Puntaje de la Pregunta *</label>
                            <input type="number" step="0.5" wire:model="newQuestionPoints" min="0"
                                {{ $newQuestionType === 'description' ? 'disabled' : '' }}
                                class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm font-bold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                    </div>

                    @if($newQuestionType === 'cloze')
                        <div class="rounded-xl border border-purple-200 bg-purple-50/60 p-3.5 dark:border-purple-800 dark:bg-purple-950/30">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                <div class="text-xs font-extrabold text-purple-900 dark:text-purple-200">
                                    🧩 Asistente de Respuestas Incrustadas (Cloze):
                                </div>
                                <label class="flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 cursor-pointer bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                                    <input type="checkbox" wire:model.live="keepOptionsForNext" class="rounded border-emerald-400 text-emerald-600">
                                    🔁 {{ __('Mantener opciones para la siguiente pregunta (KET A2)') }}
                                </label>
                            </div>
                            <div class="flex flex-wrap gap-2 mt-2">
                                <button type="button" wire:click="insertQuickClozeSnippet('multichoice')"
                                    class="rounded-lg bg-purple-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-purple-500">
                                    + Insertar Desplegable {1:MULTICHOICE:...}
                                </button>
                                <button type="button" wire:click="insertQuickClozeSnippet('shortanswer')"
                                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-indigo-500">
                                    + Insertar Hueco Texto {1:SHORTANSWER:...}
                                </button>
                                <button type="button" wire:click="insertQuickClozeSnippet('numerical')"
                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-500">
                                    + Insertar Hueco Numérico {1:NUMERICAL:...}
                                </button>
                            </div>
                        </div>
                    @endif

                    @php $isQuickKet = in_array($newQuestionType, ['multiple_choice', 'true_false', 'matching', 'cloze'], true) && $keepOptionsForNext; @endphp
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            📝 {{ $isQuickKet ? __('Contexto / Imagen / GIF e Instrucciones (se conserva entre preguntas KET A2)') : __('Enunciado de la Pregunta') }} *
                        </label>
                        <x-summernote
                            id="sn_quiztake_question"
                            model="newQuestionText"
                            placeholder="Escribe el enunciado aquí... Si es Cloze usa {1:SHORTANSWER:=Respuesta} o {1:MULTICHOICE:=Correcta~Incorrecta}"
                            height="150"
                        />
                    </div>

                    @if($isQuickKet)
                        <div class="rounded-xl border-2 border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30 p-4 space-y-1.5">
                            <label class="block text-xs font-extrabold text-emerald-900 dark:text-emerald-200">
                                ❓ {{ __('Pregunta específica (Modo KET A2 — escribe aquí la pregunta 1, 2, 3...)') }}
                            </label>
                            <input type="text" wire:model="ketSubQuestion"
                                placeholder="{{ __('Ej: 1. Who travels to school by bus? (Al guardar, arriba se conserva la imagen/instrucciones y abajo las opciones)') }}"
                                class="w-full rounded-xl border border-emerald-300 bg-white px-3.5 py-2.5 text-sm font-bold text-gray-900 focus:border-emerald-500 focus:ring-emerald-500 dark:bg-gray-800 dark:border-emerald-700 dark:text-white">
                        </div>
                    @endif

                    @if($newQuestionType === 'multiple_choice' || $newQuestionType === 'true_false')
                        <div class="space-y-2.5 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                            <div class="flex flex-wrap items-center gap-3 mb-2">
                                @if($newQuestionType === 'multiple_choice')
                                    <label class="flex items-center gap-1.5 text-xs font-bold text-indigo-600 cursor-pointer">
                                        <input type="checkbox" wire:model.live="multipleAnswersAllowed" class="rounded">
                                        {{ __('Permitir varias respuestas correctas') }}
                                    </label>
                                    <label class="flex items-center gap-1.5 text-xs font-semibold text-amber-800 cursor-pointer">
                                        <input type="checkbox" wire:model="questionShuffleAnswers" class="rounded border-amber-400 text-amber-600">
                                        🔀 {{ __('Aleatorizar opciones en esta pregunta') }}
                                    </label>
                                @endif
                                <label class="flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 cursor-pointer bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                                    <input type="checkbox" wire:model.live="keepOptionsForNext" class="rounded border-emerald-400 text-emerald-600">
                                    🔁 {{ __('Mantener opciones para la siguiente pregunta (KET A2)') }}
                                </label>
                            </div>
                            @foreach($newOptions as $index => $opt)
                                <div class="rounded-lg border p-2.5 {{ $opt['is_correct'] ? 'border-emerald-500 bg-emerald-50/40' : 'border-gray-200' }}">
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="setCorrectOption('{{ $opt['id'] }}')"
                                            class="h-5 w-5 rounded-full border-2 flex items-center justify-center {{ $opt['is_correct'] ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-gray-300' }}">
                                            @if($opt['is_correct']) ✓ @endif
                                        </button>
                                        <span class="text-xs font-mono font-bold uppercase w-6">{{ $opt['id'] }})</span>
                                        <input type="text" wire:model="newOptions.{{ $index }}.text" placeholder="Opción {{ strtoupper($opt['id']) }}" class="flex-1 rounded-lg border border-gray-300 px-2.5 py-1 text-sm dark:bg-gray-700 dark:text-white">
                                    </div>
                                    @if($newQuestionType === 'multiple_choice')
                                        <div class="mt-2 pl-7 flex flex-wrap items-center gap-2">
                                            <label class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50/70 px-2.5 py-1 text-[11px] font-bold text-indigo-800 hover:bg-indigo-100 cursor-pointer">
                                                🖼️ {{ __('Imagen opcional') }}
                                                <input type="file" wire:model="optionImageUploads.{{ $index }}" accept="image/jpeg,image/png,image/gif,image/webp" class="hidden">
                                            </label>
                                            @php
                                                $qOptPreview = !empty($optionImageUploads[$index])
                                                    ? $optionImageUploads[$index]->temporaryUrl()
                                                    : (!empty($opt['image']) ? $opt['image'] : null);
                                            @endphp
                                            @if($qOptPreview)
                                                <div class="inline-flex items-center gap-1.5 bg-white border border-gray-200 rounded-lg p-1 shadow-sm">
                                                    <img src="{{ $qOptPreview }}" alt="Opción {{ strtoupper($opt['id']) }}" class="h-10 w-auto max-w-[90px] object-contain rounded">
                                                    <button type="button" wire:click="removeQuickOptionImage({{ $index }})" class="text-red-600 hover:text-red-800 text-xs font-extrabold px-1">✕</button>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                    <input type="text" wire:model="newOptions.{{ $index }}.feedback" placeholder="💡 Retroalimentación para esta opción..." class="mt-1.5 w-full rounded border border-dashed border-gray-300 px-2.5 py-1 text-xs">
                                </div>
                            @endforeach
                            @if($newQuestionType === 'multiple_choice')
                                <button type="button" wire:click="addQuickMcOption" class="text-xs font-bold text-indigo-600 hover:underline">
                                    + {{ __('Añadir otra opción') }}
                                </button>
                            @endif
                        </div>
                    @elseif($newQuestionType === 'short_answer')
                        <div class="rounded-xl border border-blue-200 bg-blue-50/40 p-4">
                            <label class="block text-xs font-bold text-blue-900 mb-1">Respuesta Corta Aceptada (admite comodín *):</label>
                            <input type="text" wire:model="shortAnswers.0.text" placeholder="Ej: Fotosíntesis" class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-bold">
                        </div>
                    @elseif($newQuestionType === 'numerical')
                        <div class="grid grid-cols-3 gap-3 rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
                            <div>
                                <label class="block text-xs font-bold">Valor Exacto *</label>
                                <input type="text" wire:model="numericalAnswer" placeholder="9.81" class="mt-1 w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold">Tolerancia (±)</label>
                                <input type="text" wire:model="numericalTolerance" placeholder="0.05" class="mt-1 w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold">Unidad</label>
                                <input type="text" wire:model="numericalUnit" placeholder="m/s²" class="mt-1 w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                            </div>
                        </div>
                    @elseif($newQuestionType === 'calculated')
                        <div class="grid grid-cols-2 gap-3 rounded-xl border border-indigo-200 bg-indigo-50/40 p-4">
                            <div>
                                <label class="block text-xs font-bold">Fórmula (usa {a}, {b} en el enunciado) *</label>
                                <input type="text" wire:model="calculatedFormula" placeholder="{a} + {b}" class="mt-1 w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm font-mono font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold">Tolerancia (±)</label>
                                <input type="text" wire:model="calculatedTolerance" placeholder="0.1" class="mt-1 w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                            </div>
                        </div>
                    @elseif($newQuestionType === 'matching' || $newQuestionType === 'random_short_answer_matching')
                        <div class="space-y-3 rounded-xl border border-purple-200 bg-purple-50/40 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="block text-xs font-extrabold text-purple-900">
                                    🔗 Preguntas y Respuestas de Emparejamiento ({{ count($matchingPairs) }} preg. / {{ count($matchingPairs) + count($matchingDistractors) }} opciones):
                                </label>
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="flex items-center gap-1.5 text-xs font-semibold text-amber-800 cursor-pointer mr-1">
                                        <input type="checkbox" wire:model="questionShuffleAnswers" class="rounded border-amber-400 text-amber-600">
                                        🔀 {{ __('Aleatorizar opciones en esta pregunta') }}
                                    </label>
                                    <label class="flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 cursor-pointer bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-200">
                                        <input type="checkbox" wire:model.live="keepOptionsForNext" class="rounded border-emerald-400 text-emerald-600">
                                        🔁 KET A2
                                    </label>
                                    <button type="button" wire:click="addQuickMatchingPair"
                                        class="px-2.5 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-[11px] font-bold">
                                        + {{ __('Añadir Pregunta / Par') }}
                                    </button>
                                    <button type="button" wire:click="addQuickMatchingExtraStem"
                                        class="px-2.5 py-1 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold">
                                        + {{ __('Añadir Opción de Pregunta Extra') }}
                                    </button>
                                    <button type="button" wire:click="addQuickMatchingDistractor"
                                        class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold">
                                        + {{ __('Añadir Opción de Respuesta Extra') }}
                                    </button>
                                </div>
                            </div>
                            @foreach($matchingPairs as $idx => $pair)
                                <div class="grid grid-cols-12 gap-2 items-center">
                                    <input type="text" wire:model="matchingPairs.{{ $idx }}.stem" placeholder="Pregunta / Premisa {{ $idx + 1 }}" class="col-span-5 rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs">
                                    <input type="text" wire:model="matchingPairs.{{ $idx }}.answer" placeholder="Respuesta Correcta {{ $idx + 1 }}" class="col-span-6 rounded-lg border border-emerald-300 px-2.5 py-1.5 text-xs font-bold">
                                    <button type="button" wire:click="removeQuickMatchingPair({{ $idx }})" class="col-span-1 text-red-500 font-bold text-xs">✕</button>
                                </div>
                            @endforeach

                            @if(count($matchingExtraStems) > 0)
                                <div class="pt-2 border-t border-sky-200 space-y-2">
                                    <span class="block text-[11px] font-bold text-sky-900">❓ {{ __('Opciones de Pregunta Extra (Premisas adicionales):') }}</span>
                                    @foreach($matchingExtraStems as $eIdx => $extraStem)
                                        <div class="flex items-center gap-2">
                                            <input type="text" wire:model="matchingExtraStems.{{ $eIdx }}" placeholder="{{ __('Pregunta extra') }} {{ $eIdx + 1 }}..." class="flex-1 rounded-lg border border-sky-300 bg-sky-50/40 px-2.5 py-1.5 text-xs font-semibold">
                                            <button type="button" wire:click="removeQuickMatchingExtraStem({{ $eIdx }})" class="text-red-500 font-bold text-xs px-2">✕</button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if(count($matchingDistractors) > 0)
                                <div class="pt-2 border-t border-purple-200 space-y-2">
                                    <span class="block text-[11px] font-bold text-amber-800">Opciones de Respuesta Adicionales (Distractores):</span>
                                    @foreach($matchingDistractors as $dIdx => $dist)
                                        <div class="flex items-center gap-2">
                                            <input type="text" wire:model="matchingDistractors.{{ $dIdx }}" placeholder="Opción adicional {{ $dIdx + 1 }}" class="flex-1 rounded-lg border border-amber-300 bg-amber-50/40 px-2.5 py-1.5 text-xs font-semibold">
                                            <button type="button" wire:click="removeQuickMatchingDistractor({{ $dIdx }})" class="text-red-500 font-bold text-xs px-2">✕</button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-2">
                        <label class="block text-xs font-extrabold text-indigo-900">
                            🎬 {{ __('Video de Apoyo (Opcional: YouTube, Vimeo o subir MP4/WebM)') }}
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input type="text" wire:model="newQuestionVideoUrl" placeholder="https://www.youtube.com/watch?v=..."
                                class="w-full rounded-xl border-gray-300 text-xs">
                            <div>
                                <input type="file" wire:model="newQuestionVideoUpload" accept="video/mp4,video/webm,video/ogg"
                                    class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                                <div wire:loading wire:target="newQuestionVideoUpload" class="text-[11px] font-bold text-indigo-700 mt-1">
                                    ⏳ Subiendo video...
                                </div>
                                @error('newQuestionVideoUpload') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 pt-1 cursor-pointer select-none">
                            <input type="checkbox" wire:model="newQuestionRequireVideoWatch" class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs font-bold text-indigo-900">
                                🔒 {{ __('Requerir ver el video completo antes de habilitar las preguntas') }}
                            </span>
                        </label>
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-4">
                        <label class="block text-xs font-bold text-amber-900 mb-1">💡 Retroalimentación General:</label>
                        <x-summernote
                            id="sn_quiztake_feedback"
                            model="newGeneralFeedback"
                            placeholder="Explicación de la respuesta correcta..."
                            height="110"
                        />
                    </div>

                    <div class="flex justify-end gap-2">
                        @if($editingQuestionId)
                            <button type="button" wire:click="cancelEditQuestion"
                                class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-xs font-bold text-gray-700 hover:bg-gray-50">
                                Cancelar
                            </button>
                        @endif
                        <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-xs font-extrabold text-white shadow hover:bg-indigo-500">
                            {{ $editingQuestionId ? '💾 Guardar Cambios de la Pregunta' : '➕ Guardar Pregunta en el Examen' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- LISTADO DE PREGUNTAS EXISTENTES EN EL EXAMEN PARA EDITAR O ELIMINAR -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700 space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-700">
                    <h3 class="text-base font-extrabold text-gray-900 dark:text-white">
                        📋 Preguntas Cargadas en este Examen ({{ $quiz->questions->count() }})
                    </h3>
                    <span class="text-xs text-gray-500">Haz clic en <strong>✏️ Editar</strong> para cargar sus datos en el formulario superior</span>
                </div>

                @forelse($quiz->questions as $idx => $existingQ)
                    <div class="rounded-xl border p-4 transition {{ $editingQuestionId === $existingQ->id ? 'border-indigo-500 bg-indigo-50/40 ring-2 ring-indigo-300' : 'border-gray-200 bg-gray-50/40 dark:border-gray-700 dark:bg-gray-900/30' }}">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded-md bg-indigo-600 px-2 py-0.5 font-extrabold text-white">#{{ $idx + 1 }}</span>
                                    <span class="rounded-md bg-amber-100 px-2 py-0.5 font-bold text-amber-800">
                                        🧩 {{ $existingQ->pivot->part_title ?? ('Parte ' . ($existingQ->pivot->part_number ?? 1)) }}
                                    </span>
                                    <span class="rounded-md bg-gray-200 px-2 py-0.5 font-semibold text-gray-700">
                                        {{ $existingQ->type_icon }} {{ $existingQ->type_label }}
                                    </span>
                                    <span class="font-bold text-indigo-700">{{ $existingQ->pivot->max_mark }} pts</span>
                                </div>
                                <div class="text-sm text-gray-800 dark:text-gray-200 rich-content">
                                    {!! $existingQ->question_text !!}
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" wire:click="editQuestion({{ $existingQ->id }})"
                                    class="rounded-xl bg-indigo-600 hover:bg-indigo-700 px-3.5 py-2 text-xs font-extrabold text-white shadow-sm transition">
                                    ✏️ Editar
                                </button>
                                <button type="button" wire:click="removeQuestion({{ $existingQ->id }})"
                                    data-confirm="¿Quitar esta pregunta del examen?"
                                    class="rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 px-3 py-2 text-xs font-bold text-rose-700 transition">
                                    🗑️ Quitar
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-400 text-center py-6">Aún no hay preguntas cargadas en este examen.</p>
                @endforelse
            </div>
        </div>

    <!-- ==================================================== -->
    <!-- MODO ESTUDIANTE: EXAMEN CON TEMPORIZADOR Y 10 TIPOS  -->
    <!-- ==================================================== -->
    @elseif($isBlockedByAntiCheat)
        <!-- PANTALLA DE BLOQUEO DEFINITIVO POR INCUMPLIMIENTO DE SEGURIDAD ANTI-COPIA -->
        <div class="rounded-3xl bg-white shadow-2xl border-2 border-rose-500 overflow-hidden dark:bg-gray-800">
            <div class="bg-gradient-to-r from-rose-700 via-red-700 to-rose-800 px-8 py-7 text-white flex items-center gap-5">
                <div class="w-16 h-16 rounded-2xl bg-white/20 flex items-center justify-center text-4xl shrink-0 shadow-inner">
                    🚫
                </div>
                <div>
                    <span class="px-3 py-1 text-xs font-extrabold uppercase tracking-wider bg-rose-950/60 rounded-full">
                        {{ __('Examen Bloqueado por Seguridad') }}
                    </span>
                    <h2 class="text-2xl font-extrabold mt-1.5">
                        {{ __('Has incumplido las normas de Seguridad') }}
                    </h2>
                    <p class="text-rose-100 text-sm mt-0.5">
                        {{ __('Ya no tienes oportunidad de retomar este examen por cuenta propia.') }}
                    </p>
                </div>
            </div>

            <div class="p-8 space-y-5">
                <div class="rounded-2xl bg-rose-50 border-l-4 border-rose-600 p-5 text-sm text-rose-950 space-y-2">
                    <div class="font-extrabold text-rose-800">📋 {{ __('Motivo del Bloqueo Registrado:') }}</div>
                    <p class="text-xs leading-relaxed">
                        {{ $attempt?->last_expelled_reason ? __($attempt->last_expelled_reason) : __('Se detectó que minimizaste la ventana, cambiaste de pestaña/página o intentaste usar herramientas externas durante la evaluación.') }}
                    </p>
                    @if($attempt?->last_expelled_at)
                        <div class="text-[11px] font-bold text-rose-700">
                            🕒 {{ __('Fecha y hora del evento:') }} {{ $attempt->last_expelled_at->format('d/m/Y h:i:s A') }}
                        </div>
                    @endif
                </div>

                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-5 text-xs text-amber-950 leading-relaxed">
                    🔐 <strong>{{ __('¿Cómo volver a presentar el examen?') }}</strong><br>
                    {!! __('Tu acceso quedó bloqueado de forma permanente. Debes comunicarte con el <strong>Administrador o Docente de la Institución</strong>.') !!}
                </div>

                <div class="flex justify-end pt-3 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" onclick="window.location.reload()"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-6 py-3 text-xs font-extrabold text-white shadow transition">
                        🔄 {{ __('Recargar Examen (Ya tengo autorización)') }}
                    </button>
                </div>
            </div>
        </div>

    @elseif($needsRulesAcceptance)
        <!-- COMUNICACIÓN OBLIGATORIA DE REGLAS INSTITUCIONALES ANTES DE INICIAR EL EXAMEN -->
        <div class="rounded-3xl bg-white shadow-2xl border-2 border-indigo-300 overflow-hidden dark:bg-gray-800 dark:border-indigo-700">
            <div class="bg-gradient-to-r from-indigo-900 via-indigo-800 to-purple-900 px-8 py-6 text-white flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-white/15 flex items-center justify-center text-4xl shrink-0 shadow-inner">
                    🛡️
                </div>
                <div>
                    <span class="px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider bg-amber-400 text-slate-950 rounded-full">
                        Comunicación Oficial — Normas de Evaluación
                    </span>
                    <h2 class="text-2xl font-extrabold mt-1.5">
                        Reglas de Seguridad antes de Iniciar el Examen
                    </h2>
                    <p class="text-indigo-200 text-xs mt-0.5">
                        Lee detenidamente las normas establecidas por la institución. El temporizador comenzará al pulsar el botón de inicio.
                    </p>
                </div>
            </div>

            <div class="p-8 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                    <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 space-y-1">
                        <div class="font-extrabold text-rose-900 text-sm">🚫 Prohibido Copiar y Pegar</div>
                        <p class="text-rose-800 leading-relaxed">
                            Está deshabilitada la selección de texto, clic derecho, copiar, cortar, pegar y el uso de atajos de teclado.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 space-y-1">
                        <div class="font-extrabold text-rose-900 text-sm">🌐 Prohibida la Traducción Automática</div>
                        <p class="text-rose-800 leading-relaxed">
                            Está restringido el uso del traductor automático del navegador o extensiones de traducción durante la evaluación.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 space-y-1">
                        <div class="font-extrabold text-rose-900 text-sm">🤖 Prohibido el Uso de IA y Herramientas Externas</div>
                        <p class="text-rose-800 leading-relaxed">
                            No está permitido consultar herramientas de Inteligencia Artificial, buscadores ni aplicaciones externas.
                        </p>
                    </div>
                    <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 space-y-1">
                        <div class="font-extrabold text-rose-900 text-sm">🚨 Expulsión y Bloqueo Inmediato</div>
                        <p class="text-rose-800 leading-relaxed">
                            {{ app()->getLocale() === 'es' ? 'Si' : __('Si_cond') }} <strong>minimizas el navegador o cambias a otra pestaña, ventana o página</strong>, el sistema te expulsará y <strong>bloqueará tu examen definitivamente</strong>.
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl bg-amber-50 border-l-4 border-amber-500 p-4 text-xs text-amber-950 leading-relaxed">
                    ⚠️ <strong>Importante:</strong> En caso de incumplir cualquiera de estas reglas, <strong>no podrás volver a ingresar al examen por tu cuenta</strong> y deberás solicitar permiso directo al Administrador de la institución. Además, una vez presiones <em>Enviar Examen</em> y confirmes el envío, el examen quedará cerrado definitivamente sin más intentos.
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <a href="{{ route('dashboard') }}" class="text-xs font-bold text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">
                        ← Cancelar y volver al Área Personal
                    </a>
                    <button type="button" wire:click="acceptRulesAndStartExam"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-emerald-600 hover:bg-emerald-700 px-7 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-emerald-600/25 transition">
                        ✅ Acepto las Normas e Iniciar Examen Ahora →
                    </button>
                </div>
            </div>
        </div>

    @elseif($requiresPayment)
        <!-- PANTALLA DE BLOQUEO SI EL ESTUDIANTE NO HA PAGADO EL EXAMEN -->
        <div class="rounded-2xl bg-white shadow-xl border-2 border-amber-300 overflow-hidden">
            <div class="bg-gradient-to-r from-amber-600 to-orange-600 px-8 py-6 text-white flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-white/20 flex items-center justify-center text-4xl shrink-0">
                    🔒
                </div>
                <div>
                    <span class="px-2.5 py-0.5 text-xs font-extrabold uppercase tracking-wider bg-amber-900/40 rounded-full">
                        Examen de Pago Requerido
                    </span>
                    <h2 class="text-2xl font-extrabold mt-1">
                        Para presentar esta evaluación debes contar con el pago habilitado
                    </h2>
                    <p class="text-amber-100 text-sm">
                        Valor del derecho a examen: <strong>${{ number_format($quiz->price, 0, ',', '.') }}</strong>
                    </p>
                </div>
            </div>

            <div class="p-8 space-y-6">
                @if($studentPaymentRecord && $studentPaymentRecord->status === 'pending')
                    <div class="rounded-xl bg-amber-50 border-l-4 border-amber-500 p-4 text-sm text-amber-900">
                        <div class="font-extrabold">⏳ Tu comprobante de pago está en revisión por la institución</div>
                        <p class="mt-1 text-xs">
                            Referencia enviada: <strong class="font-mono">{{ $studentPaymentRecord->reference }}</strong> ({{ strtoupper($studentPaymentRecord->payment_method) }}) el {{ $studentPaymentRecord->payment_date?->format('d/m/Y') }}.
                            Tan pronto como la coordinación o el docente apruebe tu pago en el módulo de Control de Pagos, podrás iniciar el examen.
                        </p>
                    </div>
                @elseif($studentPaymentRecord && $studentPaymentRecord->status === 'rejected')
                    <div class="rounded-xl bg-red-50 border-l-4 border-red-600 p-4 text-sm text-red-900">
                        <div class="font-extrabold">❌ El pago anterior fue rechazado o suspendido</div>
                        <p class="mt-1 text-xs">Por favor verifica con tu institución o registra un nuevo comprobante válido a continuación.</p>
                    </div>
                @else
                    <div class="rounded-xl bg-indigo-50 border border-indigo-200 p-4 text-sm text-indigo-950">
                        <strong>ℹ️ ¿Cómo habilitar tu examen?</strong>
                        <p class="mt-1 text-xs text-indigo-800">
                            Realiza el pago de <strong>${{ number_format($quiz->price, 0, ',', '.') }}</strong> en tu institución y reporta aquí el número de comprobante, o solicita en secretaría/coordinación que habiliten tu acceso en el módulo de <strong>Pagos de Exámenes</strong>.
                        </p>
                    </div>
                @endif

                <form wire:submit.prevent="reportStudentPayment" class="bg-gray-50 p-6 rounded-2xl border border-gray-200 space-y-4">
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-gray-800">
                        🧾 Reportar Comprobante de Pago del Examen
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Método de Pago Utilizado *</label>
                            <select wire:model="studentPaymentMethod" class="w-full rounded-xl border-gray-300 text-sm">
                                <option value="transferencia">🏦 Transferencia Bancaria</option>
                                <option value="pse_nequi">📱 PSE / Nequi / Daviplata</option>
                                <option value="efectivo">💵 Efectivo en Tesorería / Caja</option>
                                <option value="tarjeta">💳 Tarjeta</option>
                                <option value="consignacion">📄 Consignación</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Número de Referencia / Recibo *</label>
                            <input type="text" wire:model="studentPaymentReference" placeholder="Ej: COMP-984512"
                                class="w-full rounded-xl border-gray-300 text-sm font-mono" required>
                            @error('studentPaymentReference') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Observaciones (Opcional)</label>
                        <input type="text" wire:model="studentPaymentNotes" placeholder="Ej: Pago realizado en tesorería jornada mañana..."
                            class="w-full rounded-xl border-gray-300 text-sm">
                    </div>

                    <!-- INPUT PARA CARGAR IMAGEN DEL PAGO DEL EXAMEN -->
                    <div class="p-4 rounded-xl border-2 border-dashed border-indigo-300 bg-indigo-50/40 space-y-2">
                        <label class="block text-xs font-extrabold text-indigo-900">
                            📷 Adjuntar Imagen / Foto del Comprobante de Pago (JPG, PNG, WebP) *
                        </label>
                        <input type="file" wire:model="studentPaymentImage" accept="image/*"
                            class="block w-full text-xs text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                        @error('studentPaymentImage') <span class="text-xs text-red-600 block">{{ $message }}</span> @enderror

                        @if($studentPaymentImage)
                            <div class="pt-2">
                                <span class="text-[11px] font-bold text-emerald-700 block mb-1">Vista previa de la imagen seleccionada:</span>
                                <img src="{{ $studentPaymentImage->temporaryUrl() }}" class="h-32 rounded-xl border border-indigo-200 object-contain bg-white p-1">
                            </div>
                        @elseif($studentPaymentRecord && $studentPaymentRecord->receipt_image)
                            <div class="pt-2">
                                <span class="text-[11px] font-bold text-indigo-700 block mb-1">Imagen de comprobante enviada anteriormente:</span>
                                <a href="{{ $studentPaymentRecord->receipt_image }}" target="_blank">
                                    <img src="{{ $studentPaymentRecord->receipt_image }}" class="h-32 rounded-xl border border-gray-300 object-contain bg-white p-1">
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <a href="{{ route('dashboard') }}" class="text-xs font-bold text-gray-600 hover:text-gray-900">
                            ← Volver a Mis Cursos
                        </a>
                        <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold rounded-xl shadow transition">
                            📤 Enviar Comprobante e Imagen del Pago
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @else
        @if($isFinished)
            @php
                $isExcellent = $attempt ? $attempt->isExcellentPerformance(90.0) : false;
                $scorePct = $attempt ? $attempt->scorePercentage() : 0;
            @endphp
            <!-- Resumen de Calificación Final -->
            <div class="rounded-2xl bg-gradient-to-br from-indigo-600 to-purple-700 p-8 text-center text-white shadow-lg">
                <span class="text-4xl">{{ $isExcellent ? '🏆' : '🎉' }}</span>
                <h2 class="mt-2 text-2xl font-extrabold">{{ __('¡Evaluación Finalizada!') }}</h2>
                <p class="mt-1 text-indigo-100 text-sm">
                    @if($canManage)
                        {{ __('Revisa abajo la calificación y la retroalimentación detallada de cada pregunta (vista docente).') }}
                    @else
                        {{ __('Tus respuestas han sido enviadas y registradas satisfactoriamente en el sistema.') }}
                    @endif
                </p>

                @if($quiz->show_score_to_student || $canManage)
                    <div class="mt-6 inline-flex items-baseline gap-2 rounded-xl bg-white/20 px-6 py-3 backdrop-blur-md">
                        <span class="text-xs uppercase font-medium">{{ __('Calificación Obtenida:') }}</span>
                        <span class="text-3xl font-extrabold">{{ $score }}</span>
                        <span class="text-sm font-semibold text-indigo-200">/ {{ $totalPoints > 0 ? $totalPoints : $quiz->max_grade }} pts ({{ $scorePct }}%)</span>
                        @if(!$quiz->show_score_to_student && $canManage)
                            <span class="ml-2 rounded bg-amber-400 px-2 py-0.5 text-[10px] font-extrabold text-slate-950">{{ __('Oculto al alumno') }}</span>
                        @endif
                    </div>
                @else
                    <div class="mt-6 inline-flex items-center gap-2 rounded-xl bg-white/15 px-5 py-3 backdrop-blur-md text-xs font-bold text-indigo-100">
                        🔒 {{ __('La visualización de puntaje (pts) se encuentra reservada por el docente / institución.') }}
                    </div>
                @endif

                @if($isExcellent)
                    <div class="mt-6 max-w-2xl mx-auto rounded-2xl bg-gradient-to-r from-amber-400/25 via-yellow-300/25 to-emerald-400/25 border-2 border-amber-300/70 p-5 text-white shadow-inner">
                        <div class="text-lg font-extrabold text-amber-200">
                            🌟 {{ __('¡FELICITACIONES! DESEMPEÑO EXCELENTE') }} ({{ $scorePct }}%)
                        </div>
                        <p class="mt-1.5 text-xs sm:text-sm text-amber-50 leading-relaxed">
                            {{ __('Has obtenido un resultado sobresaliente en esta evaluación. Por tu excelencia académica recibirás un reconocimiento en público por parte de la institución.') }}
                        </p>
                        @if($attempt && $attempt->recognition_download_enabled)
                            <div class="mt-4">
                                <a href="{{ route('student.reports.recognition', $attempt->id) }}" target="_blank"
                                    class="inline-flex items-center gap-2 rounded-xl bg-amber-400 hover:bg-amber-300 px-5 py-2.5 text-xs font-extrabold text-slate-950 shadow-lg transition">
                                    🏆 {{ __('Descargar Certificado de Reconocimiento') }}
                                </a>
                            </div>
                        @else
                            <div class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-950/35 px-3.5 py-1.5 text-[11px] font-bold text-amber-100">
                                🔒 {{ __('El botón de descarga de tu reconocimiento será activado por el Administrador una vez te feliciten en público.') }}
                            </div>
                        @endif
                    </div>
                @endif

                <div class="mt-6 max-w-lg mx-auto rounded-xl bg-indigo-950/50 border border-indigo-400/50 px-5 py-3 text-xs font-extrabold text-indigo-100">
                    🔒 {{ __('Tu examen fue enviado definitivamente y quedó totalmente cerrado (sin más intentos disponibles).') }}
                </div>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    @if($attempt)
                        <a href="{{ route('student.reports.download', $attempt->id) }}" target="_blank"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 px-5 py-2.5 text-xs font-extrabold text-white shadow-md transition">
                            📥 {{ __('Descargar Reporte del Examen') }}
                        </a>
                    @endif
                    <a href="{{ route('student.reports') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/30 px-4 py-2.5 text-xs font-extrabold text-white shadow transition">
                        📄 {{ __('Mis Reportes y Reconocimientos') }}
                    </a>
                    @if($canManage)
                        <button type="button" wire:click="$set('showAttemptsAuditModal', true)"
                            class="rounded-xl bg-amber-500 hover:bg-amber-400 px-4 py-2.5 text-xs font-extrabold text-slate-950 shadow transition">
                            ⚡ {{ __('Gestionar Intentos / Reiniciar por Falla de Internet o Energía') }}
                        </button>
                    @endif
                    <a href="{{ route('dashboard') }}" class="rounded-xl bg-white px-5 py-2.5 text-xs font-bold text-indigo-700 shadow hover:bg-indigo-50">
                        {{ __('Volver al Área Personal') }}
                    </a>
                </div>
            </div>

            <!-- REVISIÓN Y RETROALIMENTACIÓN PREGUNTA POR PREGUNTA (DOCENTE/ADMIN O SI EL ADMIN LO HABILITÓ PARA EL ESTUDIANTE) -->
            @if($canManage || ($quiz->show_review_to_student ?? false))
            <div class="space-y-6">
                <h3 class="text-lg font-extrabold text-gray-900 dark:text-white">
                    📋 {{ $canManage ? __('Revisión de Respuestas y Retroalimentación (Vista Docente)') : __('Revisión de Preguntas y Respuestas') }}
                </h3>

                @foreach($partsConfig as $part)
                    @php
                        $pNum = (int) $part['number'];
                        $partQuestions = $quiz->questions->filter(fn($q) => (int) ($q->pivot->part_number ?? 1) === $pNum);
                    @endphp
                    @if($partQuestions->isNotEmpty())
                        <div class="space-y-4">
                            <div class="rounded-xl bg-indigo-50 border border-indigo-200 px-4 py-2.5 dark:bg-indigo-950/40 dark:border-indigo-800">
                                <h4 class="text-sm font-extrabold text-indigo-900 dark:text-indigo-300">
                                    🧩 {{ $part['title'] }} {{ !empty($part['description']) ? '— ' . $part['description'] : '' }}
                                </h4>
                            </div>

                            @foreach($partQuestions as $q)
                                @php
                                    $res = $questionResults[$q->id] ?? ['is_correct' => false, 'score' => 0, 'feedback' => null];
                                    $isRight = !empty($res['is_correct']);
                                @endphp
                                <div class="rounded-2xl border-2 p-5 bg-white shadow-sm dark:bg-gray-800 {{ $q->type === 'description' ? 'border-blue-300' : ($isRight ? 'border-emerald-400' : 'border-red-300') }}">
                                    <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-700">
                                        <div class="flex items-center gap-2">
                                            <span class="rounded bg-gray-100 px-2 py-0.5 text-[11px] font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                                {{ $q->type_icon }} {{ $q->type_label }}
                                            </span>
                                            @if($q->type !== 'description')
                                                <span class="text-xs font-extrabold uppercase {{ $isRight ? 'text-emerald-700' : 'text-red-600' }}">
                                                    {{ $isRight ? '✅ Correcta' : '❌ Incorrecta / Parcial' }}
                                                </span>
                                            @endif
                                        </div>
                                        @if($q->type !== 'description' && ($quiz->show_score_to_student || $canManage))
                                            <span class="text-xs font-bold text-gray-600 dark:text-gray-300">
                                                {{ $res['score'] ?? 0 }} / {{ $q->pivot->max_mark }} pt(s)
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-3 text-base font-medium text-gray-900 dark:text-white rich-content">
                                        {!! $q->question_text !!}
                                    </div>

                                    @if(!empty($res['feedback']))
                                        <div class="mt-3 rounded-xl bg-indigo-50 border border-indigo-200 p-3 text-xs font-semibold text-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-200">
                                            💬 {{ $res['feedback'] }}
                                        </div>
                                    @endif

                                    @if(!empty($q->general_feedback))
                                        <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-200 rich-content">
                                            <div class="font-extrabold text-xs uppercase text-amber-800 dark:text-amber-300 mb-1">
                                                💡 Retroalimentación General de la Pregunta:
                                            </div>
                                            {!! $q->general_feedback !!}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
            @endif
        @else
            @if($quiz->questions->isEmpty())
                <div class="rounded-2xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                    <p class="text-sm text-gray-500">Este examen aún no tiene preguntas configuradas.</p>
                    @if($canManage)
                        <a href="{{ route('admin.quizzes') }}" class="mt-3 inline-block rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white">
                            Ir al Creador de Preguntas del Examen
                        </a>
                    @endif
                </div>
            @else
                {{-- ── TEMPORIZADOR FLOTANTE EN TIEMPO REAL ── --}}
                <div
                    x-data="{
                        remaining: {{ (int) $remainingSeconds }},
                        total: {{ max(60, (int) ($quiz->time_limit_minutes ?: 30) * 60) }},
                        timerInterval: null,
                        submitted: false,
                        formatTime(sec) {
                            const s = Math.max(0, Math.floor(sec));
                            const hrs = Math.floor(s / 3600);
                            const mins = Math.floor((s % 3600) / 60);
                            const secs = s % 60;
                            if (hrs > 0) {
                                return String(hrs).padStart(2, '0') + ':' + String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                            }
                            return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                        },
                        startTimer() {
                            this.timerInterval = setInterval(() => {
                                if (this.remaining > 0) {
                                    this.remaining--;
                                } else if (!this.submitted) {
                                    this.submitted = true;
                                    clearInterval(this.timerInterval);
                                    $wire.finishQuiz();
                                }
                            }, 1000);
                        }
                    }"
                    x-init="startTimer()"
                    class="sticky top-3 z-30 rounded-2xl border-2 p-4 shadow-lg backdrop-blur-md transition"
                    :class="{
                        'border-emerald-500 bg-white/95 dark:bg-gray-800/95': remaining > 300,
                        'border-amber-500 bg-amber-50/95 dark:bg-gray-800/95': remaining <= 300 && remaining > 120,
                        'border-red-600 bg-red-50/95 dark:bg-gray-800/95 animate-pulse': remaining <= 120
                    }"
                >
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="text-2xl">⏱️</span>
                            <div>
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Tiempo Restante del Examen
                                </div>
                                <div class="text-2xl font-mono font-extrabold"
                                    :class="{
                                        'text-emerald-600 dark:text-emerald-400': remaining > 300,
                                        'text-amber-600 dark:text-amber-400': remaining <= 300 && remaining > 120,
                                        'text-red-600 dark:text-red-400': remaining <= 120
                                    }"
                                    x-text="formatTime(remaining)">
                                </div>
                            </div>
                        </div>

                        <div class="flex-1 max-w-md">
                            <div class="flex justify-between text-[11px] font-semibold text-gray-500 mb-1">
                                <span>Progreso del tiempo</span>
                                <span x-text="Math.round((remaining / total) * 100) + '%'"></span>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                                <div class="h-2.5 rounded-full transition-all duration-1000"
                                    :class="{
                                        'bg-emerald-500': remaining > 300,
                                        'bg-amber-500': remaining <= 300 && remaining > 120,
                                        'bg-red-600': remaining <= 120
                                    }"
                                    :style="'width: ' + Math.max(0, Math.min(100, (remaining / total) * 100)) + '%'">
                                </div>
                            </div>
                        </div>

                        @if($canManage)
                            <!-- Botón exclusivo para el Administrador / Docente -->
                            <div class="shrink-0">
                                <button type="button" wire:click="$set('showAttemptsAuditModal', true)"
                                    class="px-3 py-2 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 text-xs font-extrabold transition flex items-center gap-1.5"
                                    title="Exclusivo Administrador: Gestionar y reiniciar intentos de estudiantes por falla de internet o energía">
                                    ⚡ Reiniciar Intento de Estudiante (Admin)
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Formulario de Examen Organizado por Partes Secuenciales --}}
                @php
                    $activeExamParts = collect($partsConfig)->filter(function ($p) use ($quiz) {
                        return $quiz->questions->contains(fn($q) => (int) ($q->pivot->part_number ?? 1) === (int) $p['number']);
                    })->sortBy('number')->values();
                    $currentPartPos = $activeExamParts->search(fn($p) => (int) $p['number'] === (int) $currentPartNumber);
                    if ($currentPartPos === false) { $currentPartPos = 0; }
                    $hasPrevPart = ($currentPartPos > 0);
                    $prevPartObj = $hasPrevPart ? $activeExamParts->get($currentPartPos - 1) : null;
                    $hasNextPart = ($currentPartPos < ($activeExamParts->count() - 1));
                    $nextPartObj = $hasNextPart ? $activeExamParts->get($currentPartPos + 1) : null;
                @endphp

                @if(!$canManage && $activeExamParts->count() > 1)
                    <!-- Barra de Progreso Secuencial por Partes (solo estudiante) -->
                    <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-4 shadow-sm">
                        <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-3">
                            @foreach($activeExamParts as $sIdx => $sp)
                                @php
                                    $spNum = (int) $sp['number'];
                                    $isCur = ($spNum === (int) $currentPartNumber);
                                    $isDone = ($sIdx < $currentPartPos);
                                    $isUnlocked = in_array($spNum, $unlockedPartNumbers ?? [], true);
                                @endphp
                                @if($isUnlocked && !$isCur && $remainingSeconds > 0)
                                    <button type="button" wire:click="goToPart({{ $spNum }})"
                                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-extrabold border transition cursor-pointer hover:ring-2 hover:ring-indigo-300
                                        {{ $isDone ? 'bg-emerald-50 text-emerald-800 border-emerald-300 hover:bg-emerald-100' : 'bg-indigo-50 text-indigo-800 border-indigo-300 hover:bg-indigo-100' }}">
                                        <span>{{ $isDone ? '✓' : '↺' }}</span>
                                        <span>{{ $sp['title'] }}</span>
                                    </button>
                                @else
                                    <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-extrabold border transition
                                        {{ $isCur ? 'bg-indigo-600 text-white border-indigo-600 shadow' : ($isDone ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-gray-100 text-gray-400 border-gray-200') }}">
                                        <span>{{ $isDone ? '✓' : ($isCur ? '●' : '🔒') }}</span>
                                        <span>{{ $sp['title'] }}</span>
                                    </div>
                                @endif
                                @if(!$loop->last)
                                    <span class="text-gray-300 font-bold">→</span>
                                @endif
                            @endforeach
                        </div>
                        <p class="mt-2 text-center text-[11px] font-semibold text-gray-500">
                            Debes completar todas las preguntas de <strong>{{ $activeExamParts->get($currentPartPos)['title'] ?? 'esta parte' }}</strong> para habilitar la siguiente parte. Mientras tengas tiempo disponible puedes regresar a revisar partes anteriores.
                        </p>
                    </div>
                @endif

                @if(!empty($partValidationError))
                    <div class="rounded-xl bg-amber-50 border-2 border-amber-400 p-4 text-xs font-extrabold text-amber-900 shadow-sm">
                        {{ $partValidationError }}
                    </div>
                @endif

                <form wire:submit.prevent="openSubmitConfirmModal"
                    x-data="window.quizVideoGate({
                        storageKey: 'synapedu_watched_videos_{{ $attempt?->id ?? ('preview_' . $quiz->id) }}',
                        isInstructor: {{ $canManage ? 'true' : 'false' }}
                    })"
                    class="space-y-8">
                    @php
                        // Secuencia continua de numeración de preguntas a través de todas las partes del examen
                        $partStartNumbers = [];
                        $runningQNum = 1;
                        foreach ($activeExamParts as $ap) {
                            $apNum = (int) $ap['number'];
                            $partStartNumbers[$apNum] = $runningQNum;
                            $runningQNum += $quiz->questions
                                ->filter(fn($qq) => (int) ($qq->pivot->part_number ?? 1) === $apNum && $qq->type !== 'description')
                                ->count();
                        }
                        $partsToRender = $canManage ? $activeExamParts : $activeExamParts->filter(fn($p) => (int) $p['number'] === (int) $currentPartNumber)->values();
                        $currentPartRequiredVideoIds = [];
                    @endphp

                    @foreach($partsToRender as $part)
                        @php
                            $pNum = (int) $part['number'];
                            $partStartNumber = $partStartNumbers[$pNum] ?? 1;
                            $globalQuestionIndex = $partStartNumber;
                            $studentSeed = $user->id . '_' . ($attempt?->id ?? 1) . '_' . $quiz->id;
                            // Respetar configuración de aleatorización de preguntas del examen
                            $partQuestions = $quiz->questions
                                ->filter(fn($q) => (int) ($q->pivot->part_number ?? 1) === $pNum)
                                ->sortBy(function ($q) use ($studentSeed, $quiz) {
                                    // Mantener bloques de lectura/descripción al inicio de la parte
                                    $prefix = $q->type === 'description' ? '0_' : '1_';
                                    if ($quiz->shuffle_questions ?? true) {
                                        return $prefix . sprintf('%010u', crc32($studentSeed . '_question_' . $q->id));
                                    }
                                    return $prefix . sprintf('%010d', (int) ($q->pivot->order ?? $q->id));
                                })
                                ->values();
                            $navGradableQuestions = $partQuestions->filter(fn($pq) => $pq->type !== 'description')->values();
                            $navGradableIds = $navGradableQuestions->pluck('id')->map(fn($id) => (int) $id)->values()->all();
                            $firstGradableId = $navGradableIds[0] ?? null;
                        @endphp

                        @if($partQuestions->isNotEmpty())
                            <div class="space-y-4"
                                wire:key="exam-part-{{ $pNum }}"
                                x-data="{
                                    activeQuestionId: {{ $firstGradableId ?: 'null' }},
                                    questionIds: {{ json_encode($navGradableIds) }},
                                    navError: '',
                                    currentHasEmptyRequired() {
                                        if (!this.activeQuestionId) return false;
                                        const card = document.getElementById('question-card-' + this.activeQuestionId);
                                        if (!card) return false;
                                        const qType = card.dataset.questionType || '';
                                        if (qType === 'cloze' || qType === 'short_answer') {
                                            const fields = card.querySelectorAll('input[type=text], select');
                                            for (const f of fields) {
                                                if (String(f.value || '').trim() === '') return true;
                                            }
                                        }
                                        return false;
                                    },
                                    selectQuestion(id) {
                                        const targetId = Number(id);
                                        if (targetId !== this.activeQuestionId && this.currentHasEmptyRequired()) {
                                            this.navError = '{{ __('⚠️ Debes responder todos los espacios en blanco / respuesta corta de esta pregunta antes de pasar a otra.') }}';
                                            return;
                                        }
                                        this.navError = '';
                                        this.activeQuestionId = targetId;
                                        this.$nextTick(() => {
                                            document.getElementById('question-card-' + targetId)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                        });
                                    },
                                    prevQuestion() {
                                        const idx = this.questionIds.indexOf(this.activeQuestionId);
                                        if (idx > 0) this.selectQuestion(this.questionIds[idx - 1]);
                                    },
                                    nextQuestion() {
                                        const idx = this.questionIds.indexOf(this.activeQuestionId);
                                        if (idx >= 0 && idx < this.questionIds.length - 1) this.selectQuestion(this.questionIds[idx + 1]);
                                    }
                                }">
                                <div x-show="navError" x-cloak class="rounded-xl bg-amber-50 border-2 border-amber-400 px-4 py-2.5 text-xs font-extrabold text-amber-900 shadow-sm" x-text="navError"></div>
                                {{-- Cabecera de la Parte del Examen --}}
                                <div class="rounded-2xl bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4 text-white shadow">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-200">
                                                {{ __('Sección :num de :total', ['num' => $pNum, 'total' => count($partsConfig)]) }}
                                            </span>
                                            <h3 class="text-lg font-extrabold">
                                                🧩 {{ $part['title'] }} {{ !empty($part['description']) ? '— ' . $part['description'] : '' }}
                                            </h3>
                                        </div>
                                        <span class="rounded-xl bg-white/20 px-3 py-1 text-xs font-extrabold backdrop-blur-sm">
                                            {{ $navGradableQuestions->count() }} {{ __('pregunta(s) en esta parte') }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Menú Rápido de Navegación por Preguntas (Ir a: 1, 2, 3... / 4, 5, 6, 7...) --}}
                                @if($navGradableQuestions->count() >= 1)
                                    <div class="sticky top-24 z-20 rounded-xl border border-indigo-200 bg-white/95 dark:bg-gray-800/95 dark:border-indigo-800 px-4 py-2.5 shadow-sm backdrop-blur-md flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-xs font-extrabold text-indigo-900 dark:text-indigo-200 mr-1">
                                                🧭 {{ __('Ir a pregunta:') }}
                                            </span>
                                            @foreach($navGradableQuestions as $navIdx => $navQ)
                                                @php
                                                    $navAns = $userAnswers[$navQ->id] ?? null;
                                                    $isAnswered = is_array($navAns)
                                                        ? !empty(array_filter($navAns, fn($v) => trim((string) $v) !== ''))
                                                        : ($navAns !== null && trim((string) $navAns) !== '');
                                                    $seqNum = $partStartNumber + $navIdx;
                                                @endphp
                                                @if(!$canManage)
                                                    <button type="button"
                                                        @click="selectQuestion({{ $navQ->id }})"
                                                        :class="activeQuestionId === {{ $navQ->id }}
                                                            ? 'bg-indigo-600 text-white border-indigo-600 ring-2 ring-indigo-300 shadow'
                                                            : '{{ $isAnswered ? 'bg-emerald-600 text-white border-emerald-600 hover:bg-emerald-700' : 'bg-indigo-50 text-indigo-800 border-indigo-200 hover:bg-indigo-600 hover:text-white dark:bg-gray-700 dark:text-gray-200 dark:border-gray-600' }}'"
                                                        class="h-8 min-w-[2rem] px-2.5 rounded-lg text-xs font-extrabold border transition">
                                                        {{ $seqNum }}
                                                    </button>
                                                @else
                                                    <button type="button"
                                                        @click="document.getElementById('question-card-{{ $navQ->id }}')?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                                                        class="h-8 min-w-[2rem] px-2.5 rounded-lg text-xs font-extrabold border transition
                                                        {{ $isAnswered
                                                            ? 'bg-emerald-600 text-white border-emerald-600 hover:bg-emerald-700'
                                                            : 'bg-indigo-50 text-indigo-800 border-indigo-200 hover:bg-indigo-600 hover:text-white dark:bg-gray-700 dark:text-gray-200 dark:border-gray-600' }}">
                                                        {{ $seqNum }}
                                                    </button>
                                                @endif
                                            @endforeach
                                        </div>

                                        @if(!$canManage && $navGradableQuestions->count() > 1)
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" @click="prevQuestion()"
                                                    :disabled="questionIds.indexOf(activeQuestionId) <= 0"
                                                    class="px-2.5 py-1 rounded-lg text-xs font-bold border border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed">
                                                    ← {{ __('Anterior') }}
                                                </button>
                                                <button type="button" @click="nextQuestion()"
                                                    :disabled="questionIds.indexOf(activeQuestionId) >= questionIds.length - 1"
                                                    class="px-2.5 py-1 rounded-lg text-xs font-bold border border-indigo-200 bg-indigo-50 text-indigo-800 hover:bg-indigo-100 disabled:opacity-40 disabled:cursor-not-allowed">
                                                    {{ __('Siguiente') }} →
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                {{-- Renderizado Polimórfico de cada uno de los 10 Tipos de Preguntas Moodle 1.9 --}}
                                @php
                                    $partDescRequiredVideoIds = $partQuestions
                                        ->filter(fn($pq) => $pq->type === 'description' && !empty($pq->video_url) && (bool) ($pq->require_video_watch ?? false))
                                        ->pluck('id')
                                        ->map(fn($id) => (int) $id)
                                        ->values()
                                        ->all();
                                    $partAllRequiredVideoIds = $partQuestions
                                        ->filter(fn($pq) => !empty($pq->video_url) && (bool) ($pq->require_video_watch ?? false))
                                        ->pluck('id')
                                        ->map(fn($id) => (int) $id)
                                        ->values()
                                        ->all();
                                    if ((int) $part['number'] === (int) $currentPartNumber) {
                                        $currentPartRequiredVideoIds = $partAllRequiredVideoIds;
                                    }
                                @endphp
                                @foreach($partQuestions as $q)
                                    @php
                                        $qRequiresOwnVideo = !empty($q->video_url) && (bool) ($q->require_video_watch ?? false);
                                        $isBlockedByPartDesc = !$canManage && ($q->type !== 'description') && !empty($partDescRequiredVideoIds);
                                    @endphp
                                    <div id="question-card-{{ $q->id }}"
                                        data-question-type="{{ $q->type }}"
                                        @if(!$canManage && $q->type !== 'description')
                                            x-show="activeQuestionId === {{ $q->id }}" x-cloak
                                        @endif
                                        class="scroll-mt-36 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                                        <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-700">
                                            <div class="flex items-center gap-2">
                                                @if($q->type !== 'description')
                                                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-600 text-xs font-extrabold text-white">
                                                        {{ $globalQuestionIndex++ }}
                                                    </span>
                                                @endif
                                                <span class="rounded-md bg-indigo-50 px-2.5 py-0.5 text-xs font-bold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                                    {{ $q->type_icon }} {{ $q->type_label }}
                                                </span>
                                            </div>
                                            @if($q->type !== 'description')
                                                <span class="rounded-full bg-amber-50 border border-amber-200 px-3 py-0.5 text-xs font-bold text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                                                    Puntúa {{ $q->pivot->max_mark }} pt(s)
                                                </span>
                                            @else
                                                <span class="text-xs font-semibold text-blue-600">Informativo / Lectura</span>
                                            @endif
                                        </div>

                                        {{-- SI LA PARTE TIENE UN VIDEO DE INSTRUCCIÓN OBLIGATORIO Y AÚN NO SE TERMINA DE VER, OCULTAR PREGUNTA --}}
                                        @if($isBlockedByPartDesc)
                                            <div x-show="!allWatched({{ json_encode($partDescRequiredVideoIds) }})" x-cloak
                                                class="mt-4 rounded-xl border-2 border-dashed border-indigo-200 bg-indigo-50/70 p-5 text-center dark:border-indigo-800 dark:bg-indigo-950/30">
                                                <div class="text-sm font-extrabold text-indigo-900 dark:text-indigo-200">
                                                    🔒 {{ __('Mira el video completo para habilitar esta pregunta') }}
                                                </div>
                                                <p class="mt-1 text-xs text-indigo-700 dark:text-indigo-300">
                                                    {{ __('Una vez finalice la reproducción del video superior, las preguntas se desbloquearán automáticamente.') }}
                                                </p>
                                            </div>
                                        @endif

                                        <div @if($isBlockedByPartDesc) x-show="allWatched({{ json_encode($partDescRequiredVideoIds) }})" x-cloak @endif>
                                        {{-- VIDEO DE APOYO DE LA PREGUNTA (SI EL DOCENTE CONFIGURÓ UNO) --}}
                                        @php
                                            $strictVideo = $qRequiresOwnVideo && !$canManage;
                                            $qVideo = \App\Support\HtmlMediaOptimizer::resolveVideoEmbed($q->video_url ?? null, $strictVideo);
                                        @endphp
                                        @if($qVideo)
                                            @if($strictVideo)
                                                {{-- MODO ESTRICTO: 1 sola reproducción, sin adelantar/retroceder, y se oculta al terminar --}}
                                                <div x-show="!isWatched({{ $q->id }})" x-cloak class="mt-4 max-w-3xl space-y-2.5">
                                                    <div wire:ignore class="relative rounded-2xl overflow-hidden border-2 border-indigo-300 bg-slate-950 shadow-md aspect-video">
                                                        @if($qVideo['kind'] === 'iframe')
                                                            <iframe
                                                                id="video-player-{{ $q->id }}"
                                                                data-video-provider="{{ $qVideo['provider'] ?? 'iframe' }}"
                                                                data-question-id="{{ $q->id }}"
                                                                src="{{ $qVideo['src'] }}"
                                                                class="w-full h-full pointer-events-none select-none" frameborder="0"
                                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                                                        @else
                                                            <video
                                                                id="video-player-{{ $q->id }}"
                                                                data-video-provider="html5"
                                                                data-question-id="{{ $q->id }}"
                                                                @contextmenu.prevent
                                                                @timeupdate="guardHtml5Seek($event)"
                                                                @seeking="guardHtml5Seek($event)"
                                                                @ended="markWatched({{ $q->id }})"
                                                                src="{{ $qVideo['src'] }}" playsinline disablePictureInPicture controlsList="nodownload noplaybackrate"
                                                                class="w-full h-full object-contain pointer-events-none select-none"></video>
                                                        @endif

                                                        {{-- Overlay inicial antes de iniciar reproducción --}}
                                                        <div x-show="!isPlaying({{ $q->id }})"
                                                            class="absolute inset-0 flex flex-col items-center justify-center bg-slate-950/75 backdrop-blur-sm p-4 text-center">
                                                            <button type="button" @click="startStrictVideo({{ $q->id }})"
                                                                class="inline-flex items-center gap-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-500 px-6 py-3.5 text-sm font-extrabold text-white shadow-xl transition transform hover:scale-105">
                                                                ▶ {{ __('Reproducir Video (1 sola vez)') }}
                                                            </button>
                                                            <p class="mt-2.5 text-xs font-semibold text-slate-200 max-w-md">
                                                                🔒 {{ __('Video de orientación única: no se puede pausar, adelantar ni retroceder. Al finalizar se cerrará el video y se habilitarán las preguntas.') }}
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <div x-show="isPlaying({{ $q->id }})" x-cloak class="inline-flex items-center gap-2 rounded-lg bg-amber-50 border border-amber-200 px-3 py-1.5 text-xs font-bold text-amber-900">
                                                        🎬 {{ __('Reproduciendo video de orientación (sin adelantar ni retroceder)... Las preguntas se habilitarán al finalizar.') }}
                                                    </div>
                                                </div>

                                                <div x-show="isWatched({{ $q->id }})" x-cloak class="mt-4 max-w-3xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800 flex items-center gap-2">
                                                    <span>✅</span>
                                                    <span>{{ __('Video de orientación finalizado y cerrado — Ya puedes responder las preguntas.') }}</span>
                                                </div>
                                            @else
                                                {{-- MODO LIBRE / DOCENTE --}}
                                                <div wire:ignore class="mt-4 rounded-2xl overflow-hidden border border-indigo-200 bg-slate-950 shadow-md aspect-video max-w-3xl">
                                                    @if($qVideo['kind'] === 'iframe')
                                                        <iframe
                                                            id="video-player-{{ $q->id }}"
                                                            data-video-provider="{{ $qVideo['provider'] ?? 'iframe' }}"
                                                            data-question-id="{{ $q->id }}"
                                                            src="{{ $qVideo['src'] }}"
                                                            class="w-full h-full" frameborder="0"
                                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                            allowfullscreen></iframe>
                                                    @else
                                                        <video
                                                            id="video-player-{{ $q->id }}"
                                                            @ended="markWatched({{ $q->id }})"
                                                            src="{{ $qVideo['src'] }}" controls playsinline class="w-full h-full object-contain"></video>
                                                    @endif
                                                </div>
                                            @endif
                                        @endif

                                        @if($qRequiresOwnVideo && $q->type !== 'description' && !$canManage)
                                            <div x-show="!isWatched({{ $q->id }})" x-cloak
                                                class="mt-4 rounded-xl border border-amber-200 bg-amber-50/70 p-4 text-xs font-bold text-amber-900">
                                                🔒 {{ __('Mira el video completo arriba para habilitar las opciones de respuesta.') }}
                                            </div>
                                        @endif

                                        <div @if($qRequiresOwnVideo && $q->type !== 'description' && !$canManage) x-show="isWatched({{ $q->id }})" x-cloak @endif>
                                        {{-- TIPO 7: CLOZE (Respuestas Incrustadas en el propio texto) --}}
                                        @if($q->type === 'cloze')
                                            @php
                                                $clozeSegments = $q->parseClozeSegments();
                                            @endphp
                                            <div class="mt-4 text-base leading-relaxed text-gray-900 dark:text-white rich-content">
                                                @foreach($clozeSegments as $seg)
                                                    @if(!empty($seg['is_blank']))
                                                        @php $bIdx = $seg['index']; @endphp
                                                        @if($seg['sub_type'] === 'select')
                                                            <select wire:model="userAnswers.{{ $q->id }}.{{ $bIdx }}"
                                                                class="mx-1 inline-block rounded-lg border-2 border-indigo-400 bg-indigo-50/50 px-2.5 py-1 text-sm font-bold text-indigo-900 dark:bg-gray-700 dark:text-white">
                                                                <option value="">— Seleccionar —</option>
                                                                @foreach($seg['choices'] as $ch)
                                                                    <option value="{{ $ch['text'] }}">{{ $ch['text'] }}</option>
                                                                @endforeach
                                                            </select>
                                                        @else
                                                            <input type="text"
                                                                wire:model="userAnswers.{{ $q->id }}.{{ $bIdx }}"
                                                                placeholder="{{ $seg['sub_type'] === 'numerical' ? '0.00' : 'Respuesta...' }}"
                                                                class="mx-1 inline-block w-36 rounded-lg border-2 border-indigo-400 bg-indigo-50/50 px-2.5 py-1 text-sm font-bold text-indigo-900 dark:bg-gray-700 dark:text-white">
                                                        @endif
                                                    @else
                                                        <span>{!! $seg['html'] !!}</span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="mt-4 text-base font-medium text-gray-900 dark:text-white rich-content">
                                                {!! $q->question_text !!}
                                            </div>
                                        @endif

                                        {{-- TIPO 1 Y 2: OPCIÓN MÚLTIPLE Y VERDADERO / FALSO --}}
                                        @if($q->type === 'multiple_choice' || $q->type === 'true_false')
                                            @php
                                                $isMulti = !empty($q->options['multiple_answers']);
                                                $rawChoices = isset($q->options['choices']) ? $q->options['choices'] : ($q->options ?? []);
                                                $shouldShuffleThisQ = is_array($q->options) && array_key_exists('shuffle_answers', $q->options)
                                                    ? (bool) $q->options['shuffle_answers']
                                                    : (bool) ($quiz->shuffle_answers ?? true);
                                                // Barajar el orden de las opciones según configuración individual de la pregunta o del examen
                                                if ($q->type === 'multiple_choice' && $shouldShuffleThisQ) {
                                                    $choices = collect($rawChoices)->sortBy(function ($opt) use ($studentSeed, $q) {
                                                        return sprintf('%010u', crc32($studentSeed . '_q_' . $q->id . '_opt_' . ($opt['id'] ?? '')));
                                                    })->values()->all();
                                                } else {
                                                    $choices = $rawChoices;
                                                }
                                            @endphp
                                            <div class="mt-4 space-y-2.5">
                                                @if($isMulti)
                                                    <p class="text-xs font-semibold text-indigo-600 mb-1">☑️ Puedes seleccionar una o varias opciones:</p>
                                                @endif
                                                @foreach($choices as $option)
                                                    <label class="flex items-center gap-3 rounded-xl border p-3.5 hover:bg-indigo-50/50 dark:hover:bg-gray-700/50 cursor-pointer transition
                                                        {{ (!$isMulti && ($userAnswers[$q->id] ?? null) === ($option['id'] ?? '')) ? 'border-indigo-600 bg-indigo-50/60 dark:border-indigo-400 dark:bg-indigo-950/30' : 'border-gray-200 dark:border-gray-700' }}">
                                                        @if($isMulti)
                                                            <input type="checkbox"
                                                                wire:model="userAnswers.{{ $q->id }}"
                                                                value="{{ $option['id'] }}"
                                                                class="h-4 w-4 rounded text-indigo-600 focus:ring-indigo-500 border-gray-300">
                                                        @else
                                                            <input type="radio"
                                                                name="question_{{ $q->id }}"
                                                                wire:model="userAnswers.{{ $q->id }}"
                                                                value="{{ $option['id'] }}"
                                                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300">
                                                        @endif
                                                        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
                                                            @if(!empty($option['image']))
                                                                <img src="{{ $option['image'] }}" alt="Opción"
                                                                    class="max-h-28 w-auto max-w-[180px] object-contain rounded-lg border border-gray-200 bg-white p-1 shrink-0" decoding="sync">
                                                            @endif
                                                            @if(!empty($option['text']))
                                                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200 rich-content">
                                                                    {!! $option['text'] !!}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </label>
                                                @endforeach
                                            </div>

                                        {{-- TIPO 3: RESPUESTA CORTA --}}
                                        @elseif($q->type === 'short_answer')
                                            <div class="mt-4">
                                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Escribe tu respuesta corta:</label>
                                                <input type="text"
                                                    wire:model="userAnswers.{{ $q->id }}"
                                                    placeholder="Escribe la palabra o concepto exacto..."
                                                    class="w-full max-w-md rounded-xl border-2 border-gray-300 px-4 py-2.5 text-sm font-semibold focus:border-indigo-600 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                            </div>

                                        {{-- TIPO 4 Y 5: NUMÉRICA Y CALCULADA --}}
                                        @elseif($q->type === 'numerical' || $q->type === 'calculated')
                                            <div class="mt-4 flex items-center gap-3">
                                                <div class="w-full max-w-xs">
                                                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Respuesta Numérica:</label>
                                                    <input type="text"
                                                        wire:model="userAnswers.{{ $q->id }}"
                                                        placeholder="Ej: 12.5"
                                                        class="w-full rounded-xl border-2 border-gray-300 px-4 py-2.5 text-sm font-mono font-bold focus:border-indigo-600 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                                </div>
                                                @if(!empty($q->options['unit']))
                                                    <span class="mt-5 rounded-lg bg-gray-100 px-3 py-2 text-sm font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                                                        {{ $q->options['unit'] }}
                                                    </span>
                                                @endif
                                            </div>

                                        {{-- TIPO 6 Y 8: EMPAREJAMIENTO Y EMPAREJAMIENTO ALEATORIO --}}
                                        @elseif($q->type === 'matching' || $q->type === 'random_short_answer_matching')
                                            @php
                                                $pairs = $q->options['pairs'] ?? [];
                                                $distractors = $q->options['distractors'] ?? [];
                                                $extraStems = array_values(array_filter(array_map('trim', $q->options['extra_stems'] ?? []), fn($s) => $s !== ''));
                                                $stems = array_values(array_filter($pairs, fn($p) => !empty(trim($p['stem'] ?? ''))));
                                                foreach ($extraStems as $es) {
                                                    $stems[] = ['stem' => $es, 'answer' => '', 'is_extra' => true];
                                                }
                                                $shouldShuffleMatch = is_array($q->options) && array_key_exists('shuffle_answers', $q->options)
                                                    ? (bool) $q->options['shuffle_answers']
                                                    : (bool) ($quiz->shuffle_answers ?? true);
                                                $answersCol = collect($pairs)
                                                    ->pluck('answer')
                                                    ->merge($distractors)
                                                    ->map(fn($a) => trim((string) $a))
                                                    ->filter()
                                                    ->unique();
                                                $allAnswers = ($shouldShuffleMatch
                                                    ? $answersCol->sortBy(fn($ans) => sprintf('%010u', crc32($studentSeed . '_match_' . $q->id . '_' . $ans)))
                                                    : $answersCol)
                                                    ->values()
                                                    ->all();
                                            @endphp
                                            <div class="mt-4 space-y-3">
                                                <p class="text-xs text-gray-500">Selecciona de la lista desplegable la pareja correcta para cada enunciado:</p>
                                                @foreach($stems as $pIdx => $pair)
                                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center rounded-xl border border-gray-200 bg-gray-50/60 p-3 dark:border-gray-700 dark:bg-gray-900/40">
                                                        <div class="sm:col-span-7 text-sm font-semibold text-gray-800 dark:text-gray-200">
                                                            {{ $pair['stem'] }}
                                                        </div>
                                                        <div class="sm:col-span-5">
                                                            <select wire:model="userAnswers.{{ $q->id }}.{{ $pIdx }}"
                                                                class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-indigo-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                                                <option value="">— Elegir respuesta —</option>
                                                                @foreach($allAnswers as $ansOpt)
                                                                    <option value="{{ $ansOpt }}">{{ $ansOpt }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>

                                        {{-- TIPO 9: ENSAYO --}}
                                        @elseif($q->type === 'essay')
                                            <div class="mt-4">
                                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Redacta el desarrollo de tu respuesta:</label>
                                                <textarea
                                                    wire:model="userAnswers.{{ $q->id }}"
                                                    rows="{{ $q->options['response_lines'] ?? 8 }}"
                                                    placeholder="Desarrolla aquí tu respuesta..."
                                                    class="w-full rounded-xl border-2 border-gray-300 p-4 text-sm focus:border-indigo-600 dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                                            </div>
                                        @endif
                                        </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endforeach

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl bg-white p-5 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                        <div class="flex flex-wrap items-center gap-3">
                            @if(!$canManage && $hasPrevPart && $remainingSeconds > 0)
                                <button
                                    type="button"
                                    wire:click="goToPreviousPart"
                                    class="rounded-xl border-2 border-indigo-200 bg-indigo-50 px-5 py-2.5 text-sm font-extrabold text-indigo-800 hover:bg-indigo-100 transition">
                                    ⬅️ Volver a {{ $prevPartObj['title'] ?? 'Parte Anterior' }}
                                </button>
                            @endif
                            <div class="text-xs text-gray-500">
                                @if(!$canManage && $hasNextPart)
                                    Responde todas las preguntas de esta parte para avanzar a <strong>{{ $nextPartObj['title'] ?? 'la siguiente parte' }}</strong>.
                                @else
                                    Verifica todas tus respuestas antes de confirmar el envío definitivo.
                                @endif
                            </div>
                        </div>
                        @if(!$canManage && $hasNextPart)
                            <div class="flex flex-col items-end gap-1.5">
                                <button
                                    type="button"
                                    wire:click="goToNextPart"
                                    :disabled="!allWatched({{ json_encode($currentPartRequiredVideoIds) }})"
                                    :class="!allWatched({{ json_encode($currentPartRequiredVideoIds) }}) ? 'opacity-50 cursor-not-allowed bg-gray-400' : 'bg-emerald-600 hover:bg-emerald-500'"
                                    class="rounded-xl px-6 py-3 text-sm font-extrabold text-white shadow-md transition">
                                    ➡️ Terminar Parte y Pasar a {{ $nextPartObj['title'] ?? 'Siguiente Parte' }} →
                                </button>
                                <span x-show="!allWatched({{ json_encode($currentPartRequiredVideoIds) }})" x-cloak class="text-[11px] font-bold text-amber-700">
                                    🔒 {{ __('Debes terminar de ver el video para pasar a la siguiente parte.') }}
                                </span>
                            </div>
                        @else
                            <div class="flex flex-col items-end gap-1.5">
                                <button
                                    type="button"
                                    wire:click="openSubmitConfirmModal"
                                    :disabled="!allWatched({{ json_encode($currentPartRequiredVideoIds) }})"
                                    :class="!allWatched({{ json_encode($currentPartRequiredVideoIds) }}) ? 'opacity-50 cursor-not-allowed bg-gray-400' : 'bg-indigo-600 hover:bg-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2'"
                                    class="rounded-xl px-6 py-3 text-sm font-extrabold text-white shadow-md transition">
                                    ✅ Terminar y Enviar Todo el Examen →
                                </button>
                                <span x-show="!allWatched({{ json_encode($currentPartRequiredVideoIds) }})" x-cloak class="text-[11px] font-bold text-amber-700">
                                    🔒 {{ __('Debes terminar de ver el video para enviar el examen.') }}
                                </span>
                            </div>
                        @endif
                    </div>
                </form>

                <!-- MODAL DE CONFIRMACIÓN DEFINITIVA DE ENVÍO DEL EXAMEN -->
                @if($showSubmitConfirmModal)
                    <div class="fixed inset-0 flex items-center justify-center bg-slate-950/75 backdrop-blur-sm p-4" style="z-index: 10015;">
                        <div class="w-full max-w-md rounded-3xl bg-white dark:bg-gray-800 shadow-2xl border-2 border-indigo-400 overflow-hidden">
                            <div class="bg-gradient-to-r from-indigo-700 to-purple-700 px-6 py-5 text-white flex items-center gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl shrink-0">
                                    📨
                                </div>
                                <div>
                                    <h3 class="text-lg font-extrabold">¿Confirmar Envío del Examen?</h3>
                                    <p class="text-xs text-indigo-100">Esta acción cerrará definitivamente tu evaluación.</p>
                                </div>
                            </div>
                            <div class="p-6 space-y-5">
                                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-950 leading-relaxed">
                                    ⚠️ <strong>Advertencia:</strong> Una vez que confirmes el envío, <strong>ya no tendrás más intentos</strong> ni podrás modificar tus respuestas. El examen quedará <strong>totalmente cerrado</strong>.
                                </div>
                                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                                    <button type="button" wire:click="$set('showSubmitConfirmModal', false)"
                                        class="px-4 py-2.5 rounded-xl border border-gray-300 bg-white text-gray-700 text-xs font-bold hover:bg-gray-50 transition">
                                        Seguir Revisando
                                    </button>
                                    <button type="button" wire:click="confirmFinalSubmit"
                                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-lg shadow-emerald-600/25 transition">
                                        ✅ Sí, Enviar Definitivamente
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endif
        @endif
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL DOCENTE/ADMIN: GESTIÓN DE INTENTOS Y BITÁCORA DE JUSTIFICACIONES    -->
    <!-- ========================================================================= -->
    @if($showAttemptsAuditModal && $canManage)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm overflow-y-auto">
            <div class="w-full max-w-4xl rounded-2xl bg-white shadow-2xl border border-gray-200 overflow-hidden my-8">
                <div class="bg-slate-900 px-6 py-4 text-white flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-extrabold">🔄 Control de Intentos y Reinicios Justificados (Internet / Energía)</h3>
                        <p class="text-xs text-slate-300">{{ $quiz->activity->title ?? 'Examen' }}</p>
                    </div>
                    <button wire:click="$set('showAttemptsAuditModal', false)" class="text-slate-300 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-6 max-h-[80vh] overflow-y-auto">
                    <!-- 1. Intentos Activos o Finalizados -->
                    <div>
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900 mb-2">
                            📋 Intentos Actuales de Estudiantes ({{ $allAttempts->count() }})
                        </h4>
                        <div class="border rounded-xl overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="bg-gray-50 font-bold text-gray-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left">Estudiante</th>
                                        <th class="px-4 py-2.5 text-left">Estado</th>
                                        <th class="px-4 py-2.5 text-left">Puntaje</th>
                                        <th class="px-4 py-2.5 text-left">Inicio</th>
                                        <th class="px-4 py-2.5 text-right">Acción por Contingencia</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($allAttempts as $att)
                                        <tr>
                                            <td class="px-4 py-2.5 font-bold text-gray-900">
                                                {{ $att->user?->name }}
                                                <span class="text-gray-400 font-mono block">{{ $att->user?->username ?? $att->user?->email }}</span>
                                            </td>
                                            <td class="px-4 py-2.5">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    @if($att->status === 'finished')
                                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold whitespace-nowrap">{{ __('Finalizado') }}</span>
                                                    @elseif($att->status === 'blocked_anticheat')
                                                        <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-extrabold whitespace-nowrap">🚫 {{ __('Bloqueado (Anti-Copia)') }}</span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold whitespace-nowrap">{{ __('En curso') }}</span>
                                                    @endif
                                                    @if($att->expelled_count > 0)
                                                        <span class="px-2 py-0.5 rounded bg-red-100 text-red-800 font-extrabold whitespace-nowrap" title="{{ $att->last_expelled_reason }}">
                                                            🚨 {{ $att->expelled_count }} {{ __('infracción(es)') }}
                                                        </span>
                                                    @endif
                                                    @if(($att->reauthorize_count ?? 0) > 0)
                                                        <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-extrabold whitespace-nowrap">
                                                            🔓 {{ $att->reauthorize_count }} {{ __('autorización(es)') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-4 py-2.5 font-extrabold text-indigo-700">
                                                {{ $att->total_score ?? '0.00' }} pts
                                            </td>
                                            <td class="px-4 py-2.5 text-gray-500">
                                                {{ $att->started_at?->format('d/m/Y H:i') }}
                                            </td>
                                            <td class="px-4 py-2.5 text-right space-x-1.5">
                                                @if($att->status === 'finished')
                                                    <a href="{{ route('admin.attempts.review', $att->id) }}"
                                                        class="inline-block px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg font-extrabold">
                                                        🔍 {{ __('Ver Respuestas') }}
                                                    </a>
                                                @endif
                                                @if($att->status === 'blocked_anticheat')
                                                    <button type="button"
                                                        wire:click="authorizeBlockedStudent({{ $att->id }})"
                                                        class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-extrabold">
                                                        🔓 {{ __('Autorizar Retomar') }}
                                                    </button>
                                                @endif
                                                @if($att->isExcellentPerformance(90.0))
                                                    <button type="button"
                                                        wire:click="toggleRecognitionDownload({{ $att->id }})"
                                                        class="px-3 py-1.5 rounded-lg font-extrabold border transition {{ $att->recognition_download_enabled ? 'bg-amber-400 text-slate-950 border-amber-500 hover:bg-amber-300' : 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100' }}">
                                                        {{ $att->recognition_download_enabled ? '🏆 ' . __('Reconocimiento Activo') : '🏆 ' . __('Activar Reconocimiento') }}
                                                    </button>
                                                @endif
                                                <button type="button"
                                                    wire:click="openResetAttemptModal({{ $att->user_id }})"
                                                    class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg font-extrabold">
                                                    🗑️ Borrar Intento
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-5 text-center text-gray-400">No hay intentos activos en este momento.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 2. Bitácora de Auditoría de Intentos Borrados con su Justificación -->
                    <div>
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-amber-800 mb-2">
                            ⚡ Historial de Intentos Borrados y Justificaciones (Internet / Energía)
                        </h4>
                        <div class="border rounded-xl overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="bg-amber-50 font-bold text-amber-900 uppercase">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left">Fecha / Hora</th>
                                        <th class="px-4 py-2.5 text-left">Estudiante</th>
                                        <th class="px-4 py-2.5 text-left">Causa</th>
                                        <th class="px-4 py-2.5 text-left">Justificación Registrada</th>
                                        <th class="px-4 py-2.5 text-left">Autorizado por</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($resetLogs as $log)
                                        <tr>
                                            <td class="px-4 py-2.5 text-gray-600 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                            <td class="px-4 py-2.5 font-bold text-gray-900">{{ $log->student?->name }}</td>
                                            <td class="px-4 py-2.5 font-semibold text-amber-800">{{ $log->reasonLabel() }}</td>
                                            <td class="px-4 py-2.5 text-gray-700">{{ $log->justification }}</td>
                                            <td class="px-4 py-2.5 text-gray-500">{{ $log->resetByUser?->name }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-5 text-center text-gray-400">Aún no se han registrado reinicios de intentos en este examen.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL: BORRAR INTENTO Y EMPEZAR DE NUEVO CON JUSTIFICACIÓN OBLIGATORIA    -->
    <!-- Renderizado con z-index superior (10000) para mostrarse encima de todo    -->
    <!-- ========================================================================= -->
    @if($showResetAttemptModal)
        <div class="fixed inset-0 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm" style="z-index: 10000;">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border-2 border-red-500 overflow-hidden">
                <div class="bg-gradient-to-r from-amber-600 to-red-600 px-6 py-4 text-white flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-extrabold">⚡ Borrar Intento y Empezar de Nuevo</h3>
                        <p class="text-xs text-amber-100">Por contingencia de conexión a Internet, corte de energía o falla técnica</p>
                    </div>
                    <button type="button" wire:click="$set('showResetAttemptModal', false)" class="text-white/80 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit.prevent="confirmResetAttempt" class="p-6 space-y-4">
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900">
                        ⚠️ <strong>Atención:</strong> Al confirmar, el intento del estudiante se borrará por completo y podrá comenzar el examen desde cero con el temporizador reiniciado. Esta acción quedará registrada en la bitácora con tu justificación.
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-gray-700 mb-1">Motivo de la Contingencia *</label>
                        <select wire:model="resetReasonCategory" class="w-full rounded-xl border-gray-300 text-sm font-semibold">
                            @foreach($resetReasons as $rKey => $rLabel)
                                <option value="{{ $rKey }}">{{ $rLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-gray-700 mb-1">
                            Justificación Detallada (Obligatoria) *
                        </label>
                        <textarea wire:model="resetJustification" rows="3"
                            placeholder="Describe qué ocurrió (ej: Se fue la energía eléctrica en el sector del estudiante / Se cayó la conexión a Internet durante la Parte 1 del examen...)"
                            class="w-full rounded-xl border-gray-300 text-sm" required></textarea>
                        @error('resetJustification') <span class="text-xs text-red-600 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t">
                        <button type="button" wire:click="$set('showResetAttemptModal', false)"
                            class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold shadow-md">
                            🗑️ Confirmar Justificación y Borrar Intento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ======================================================================================== -->
    <!-- MODAL INFORMATIVO AL REINGRESAR AL EXAMEN TRAS SER EXPULSADO POR CAMBIAR DE VENTANA / IA -->
    <!-- ======================================================================================== -->
    @if($showExpulsionNoticeModal && $attempt)
        <div class="fixed inset-0 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm" style="z-index: 10020;">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border-2 border-red-600 overflow-hidden">
                <div class="bg-gradient-to-r from-red-600 to-rose-700 px-6 py-5 text-white flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-white/20 flex items-center justify-center text-3xl shrink-0">
                        🚨
                    </div>
                    <div>
                        <span class="px-2.5 py-0.5 text-[11px] font-extrabold uppercase tracking-wider bg-red-950/50 rounded-full">
                            Alerta de Seguridad #{{ $attempt->expelled_count }}
                        </span>
                        <h3 class="text-lg font-extrabold mt-1">
                            Fuiste retirado del examen por salir de la ventana
                        </h3>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <div class="rounded-xl bg-red-50 border-l-4 border-red-600 p-4 text-xs text-red-950 space-y-1.5">
                        <div class="font-extrabold text-sm text-red-800">
                            📋 ¿Qué ocurrió en tu sesión anterior?
                        </div>
                        <p class="leading-relaxed">
                            {{ $attempt->last_expelled_reason ?: 'Minimizaste la ventana o cambiaste a otra pestaña/aplicación durante el examen.' }}
                        </p>
                        @if($attempt->last_expelled_at)
                            <div class="text-[11px] font-bold text-red-700 pt-1">
                                🕒 Hora del evento registrado: {{ $attempt->last_expelled_at->format('d/m/Y h:i:s A') }}
                            </div>
                        @endif
                    </div>

                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900 leading-relaxed">
                        ⚠️ <strong>Normas de Evaluación:</strong> Durante este examen está restringido el copiado, la traducción automática y el cambio de ventana o uso de herramientas externas / Inteligencia Artificial. Si vuelves a minimizar o cambiar de página, el sistema te sacará nuevamente y notificará a tu institución.
                    </div>

                    <div class="flex justify-end pt-2 border-t">
                        <button type="button" wire:click="acknowledgeExpulsionNotice"
                            class="w-full sm:w-auto px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-lg transition">
                            ✅ Entendido, Continuar con mi Examen
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        window.quizVideoGate = window.quizVideoGate || function (cfg) {
            return {
                storageKey: cfg.storageKey,
                watched: [],
                playing: [],
                ytPlayers: {},
                html5MaxTime: {},
                isInstructor: !!cfg.isInstructor,
                init() {
                    try {
                        const raw = localStorage.getItem(this.storageKey);
                        if (raw) this.watched = JSON.parse(raw) || [];
                    } catch (e) {}
                    window.addEventListener('quiz-video-watched', (ev) => {
                        if (ev.detail && ev.detail.qid) this.markWatched(ev.detail.qid);
                    });
                    this.$nextTick(() => this.bindExternalPlayers());
                },
                isWatched(qid) {
                    if (this.isInstructor) return true;
                    return this.watched.includes(Number(qid));
                },
                isPlaying(qid) {
                    return this.playing.includes(Number(qid));
                },
                allWatched(ids) {
                    if (this.isInstructor || !Array.isArray(ids) || ids.length === 0) return true;
                    return ids.every(id => this.isWatched(id));
                },
                markWatched(qid) {
                    const id = Number(qid);
                    this.playing = this.playing.filter(p => p !== id);
                    if (!this.watched.includes(id)) {
                        this.watched = [...this.watched, id];
                        try { localStorage.setItem(this.storageKey, JSON.stringify(this.watched)); } catch (e) {}
                    }
                },
                startStrictVideo(qid) {
                    const id = Number(qid);
                    if (this.isWatched(id)) return;
                    if (!this.playing.includes(id)) {
                        this.playing = [...this.playing, id];
                    }
                    const el = document.getElementById('video-player-' + id);
                    if (!el) return;
                    const provider = el.dataset.videoProvider;
                    if (provider === 'html5') {
                        this.html5MaxTime[id] = 0;
                        el.play().catch(() => {});
                    } else if (provider === 'youtube') {
                        if (this.ytPlayers[id] && typeof this.ytPlayers[id].playVideo === 'function') {
                            this.ytPlayers[id].playVideo();
                        } else {
                            try {
                                el.contentWindow.postMessage(JSON.stringify({ event: 'command', func: 'playVideo', args: [] }), '*');
                            } catch (e) {}
                        }
                    } else if (provider === 'vimeo') {
                        try {
                            el.contentWindow.postMessage(JSON.stringify({ method: 'play' }), '*');
                        } catch (e) {}
                    }
                },
                guardHtml5Seek(ev) {
                    const video = ev.target;
                    const id = Number(video.dataset.questionId || 0);
                    if (!id || this.isInstructor) return;
                    const prev = this.html5MaxTime[id] || 0;
                    if (Math.abs(video.currentTime - prev) > 1.5 && ev.type === 'seeking') {
                        video.currentTime = prev;
                        return;
                    }
                    if (video.currentTime > prev && (video.currentTime - prev) <= 1.5) {
                        this.html5MaxTime[id] = video.currentTime;
                    } else if (video.currentTime < prev - 0.5) {
                        video.currentTime = prev;
                    }
                },
                bindExternalPlayers() {
                    const ytFrames = this.$el.querySelectorAll('iframe[data-video-provider="youtube"]');
                    if (ytFrames.length > 0) {
                        const attachYt = () => {
                            ytFrames.forEach((frame) => {
                                if (frame.dataset.ytBound) return;
                                frame.dataset.ytBound = '1';
                                const qid = Number(frame.dataset.questionId);
                                this.ytPlayers[qid] = new window.YT.Player(frame.id, {
                                    events: {
                                        onStateChange: (e) => {
                                            if (e.data === 0) {
                                                window.dispatchEvent(new CustomEvent('quiz-video-watched', { detail: { qid } }));
                                            }
                                        }
                                    }
                                });
                            });
                        };
                        if (window.YT && window.YT.Player) {
                            attachYt();
                        } else {
                            const prevReady = window.onYouTubeIframeAPIReady;
                            window.onYouTubeIframeAPIReady = () => {
                                if (typeof prevReady === 'function') prevReady();
                                attachYt();
                            };
                            if (!document.getElementById('synapedu-yt-api')) {
                                const s = document.createElement('script');
                                s.id = 'synapedu-yt-api';
                                s.src = 'https://www.youtube.com/iframe_api';
                                document.head.appendChild(s);
                            }
                        }
                    }

                    const vimeoFrames = this.$el.querySelectorAll('iframe[data-video-provider="vimeo"]');
                    if (vimeoFrames.length > 0 && !window.__synapeduVimeoBound) {
                        window.__synapeduVimeoBound = true;
                        window.addEventListener('message', (event) => {
                            if (!String(event.origin || '').includes('vimeo.com')) return;
                            try {
                                const data = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
                                if (data && (data.event === 'finish' || data.event === 'ended')) {
                                    document.querySelectorAll('iframe[data-video-provider="vimeo"]').forEach((f) => {
                                        if (f.contentWindow === event.source) {
                                            window.dispatchEvent(new CustomEvent('quiz-video-watched', { detail: { qid: f.dataset.questionId } }));
                                        }
                                    });
                                }
                            } catch (e) {}
                        });
                        vimeoFrames.forEach((f) => {
                            f.addEventListener('load', () => {
                                try {
                                    f.contentWindow.postMessage(JSON.stringify({ method: 'addEventListener', value: 'finish' }), '*');
                                } catch (e) {}
                            });
                        });
                    }
                }
            };
        };
    </script>
</div>
