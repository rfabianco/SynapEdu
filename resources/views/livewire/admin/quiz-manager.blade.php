<div class="space-y-6">

    {{-- ───────────── CABECERA ───────────── --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">
                📝 Banco de Preguntas Avanzado (10 Tipos de Evaluación)
            </span>
            <h1 class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white">
                @if($step === 'list')          Gestión de Exámenes y Cuestionarios
                @elseif($step === 'create')    Crear Nuevo Cuestionario por Partes
                @elseif($step === 'questions') Banco de Preguntas — {{ $quizTitle }}
                @endif
            </h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                @if($step === 'list')          Soporta los 10 tipos de preguntas: Opción Múltiple, V/F, Respuesta Corta, Numérica, Calculada, Emparejamiento, Cloze, Emparejamiento Aleatorio, Ensayo y Descripción.
                @elseif($step === 'create')    Paso 1 de 2: Define los datos generales, si es de pago o gratuito, el temporizador y las Partes del Examen.
                @elseif($step === 'questions') Paso 2 de 2: Escoge cualquiera de los 10 tipos de pregunta, edita  y agrega retroalimentación.
                @endif
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if($step === 'list')
                <button wire:click="goCreate"
                    class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-bold text-white shadow hover:bg-amber-400 transition">
                    ➕ Crear Nuevo Examen
                </button>
            @else
                <button wire:click="goBack"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300">
                    ← Volver a la Lista
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm font-medium text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════
         PASO 0 — LISTA DE CUESTIONARIOS EXISTENTES
    ═══════════════════════════════════════════════════════════ --}}
    @if($step === 'list')
        <div class="flex items-center gap-3 rounded-xl bg-white p-4 border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
            <label class="text-xs font-semibold text-gray-700 dark:text-gray-300 shrink-0">Filtrar por asignatura:</label>
            <select wire:model.live="selectedCourseId" wire:change="loadQuizzes"
                class="w-full max-w-md rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                <option value="">— Todas las categorías y cursos —</option>
                @foreach($courses as $c)
                    <option value="{{ $c->id }}">
                        {{ $c->category->name ?? 'Sin Categoría' }} — {{ $c->fullname }} ({{ $c->shortname }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:border-gray-700 dark:bg-gray-700/50 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-3.5">Nombre del Examen</th>
                        <th class="px-4 py-3.5">Curso / Sección</th>
                        <th class="px-4 py-3.5">Estructura por Partes</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap">Preguntas</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap">Temporizador</th>
                        <th class="px-3 py-3.5 text-center whitespace-nowrap">Nota Máx</th>
                        <th class="px-4 py-3.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($quizzes as $act)
                        @php
                            $quiz = $act->actable;
                            $parts = $quiz?->parts_config ?? [];
                            $plannedTotal = collect($parts)->sum('target_questions');
                            $loadedCount = $quiz?->questions?->count() ?? 0;
                        @endphp
                        <tr class="hover:bg-gray-50/75 dark:hover:bg-gray-700/30 transition">
                            <td class="px-4 py-3.5 font-semibold text-gray-900 dark:text-white">
                                <div class="flex items-start gap-2.5">
                                    <span class="text-xl shrink-0 mt-0.5">📝</span>
                                    <div class="space-y-1">
                                        <div class="font-extrabold text-gray-900 dark:text-white">{{ $act->title }}</div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($quiz?->is_paid)
                                                <span class="whitespace-nowrap rounded-full bg-amber-100 border border-amber-300 px-2 py-0.5 text-[10px] font-extrabold text-amber-900">
                                                    💲 De Pago: ${{ number_format($quiz->price, 0, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="whitespace-nowrap rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                                    Gratuito
                                                </span>
                                            @endif
                                            <span class="text-[11px] font-normal text-gray-400 whitespace-nowrap">ID Quiz: #{{ $act->actable_id }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <span class="inline-block whitespace-nowrap rounded bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold mb-1">
                                    📁 {{ $act->section?->course?->category?->name ?? 'General' }}
                                </span>
                                <div class="font-bold text-gray-800 dark:text-gray-200">{{ $act->section?->course?->fullname }} ({{ $act->section?->course?->shortname }})</div>
                                <div class="text-gray-500">{{ $act->section?->title }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                @if(!empty($parts))
                                    <div class="flex flex-wrap gap-1 max-w-[180px]">
                                        @foreach($parts as $p)
                                            <span class="whitespace-nowrap rounded bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                                                {{ $p['title'] }}: {{ $p['target_questions'] }} preg.
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-gray-400">General</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                <span class="inline-flex items-center justify-center rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-bold text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300">
                                    {{ $loadedCount }}{{ $plannedTotal > 0 ? ' / ' . $plannedTotal : '' }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-center text-xs font-semibold text-amber-700 dark:text-amber-400 whitespace-nowrap">
                                ⏱️ {{ $quiz?->time_limit_minutes ?? '-' }} min
                            </td>
                            <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                <div class="font-mono font-bold text-gray-900 dark:text-white">{{ $quiz?->max_grade ?? '-' }} pts</div>
                                @if($quiz)
                                    <div class="mt-1 flex flex-col items-center gap-1">
                                        <button type="button" wire:click="toggleShowScore({{ $quiz->id }})"
                                            class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-[10px] font-extrabold border transition {{ $quiz->show_score_to_student ? 'bg-emerald-50 text-emerald-800 border-emerald-300 hover:bg-emerald-100' : 'bg-amber-50 text-amber-800 border-amber-300 hover:bg-amber-100' }}"
                                            title="Clic para habilitar o deshabilitar que el alumno vea sus puntos obtenidos">
                                            {{ $quiz->show_score_to_student ? '👁️ Pts Visibles' : '🙈 Pts Ocultos' }}
                                        </button>

                                        <button type="button" wire:click="toggleAntiCheat({{ $quiz->id }})"
                                            class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-[10px] font-extrabold border transition {{ ($quiz->enable_anti_cheat ?? true) ? 'bg-indigo-50 text-indigo-800 border-indigo-300 hover:bg-indigo-100' : 'bg-gray-100 text-gray-600 border-gray-300 hover:bg-gray-200' }}"
                                            title="Clic para activar o desactivar protección anti-copia, anti-traducción y salida automática al cambiar de pestaña">
                                            {{ ($quiz->enable_anti_cheat ?? true) ? '🛡️ Anti-Copia/IA: SÍ' : '🛡️ Anti-Copia/IA: NO' }}
                                        </button>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="flex flex-wrap justify-end gap-1.5 min-w-[205px]">
                                    <button wire:click="goEdit({{ $act->id }})"
                                        class="inline-flex items-center whitespace-nowrap rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-bold text-amber-800 border border-amber-200 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800">
                                        ⚙️ Editar Examen
                                    </button>
                                    <button wire:click="goToQuestions({{ $act->id }})"
                                        class="inline-flex items-center whitespace-nowrap rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:text-indigo-300">
                                        ✏️ Preguntas y Partes
                                    </button>
                                    <a href="{{ route('quiz.show', $act->actable_id) }}"
                                        class="inline-flex items-center whitespace-nowrap rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        👁️ Rendir / Vista Previa
                                    </a>
                                    <button wire:click="deleteQuiz({{ $act->id }})"
                                        data-confirm="¿Eliminar este cuestionario y todas sus preguntas e intentos?"
                                        class="inline-flex items-center whitespace-nowrap rounded-lg bg-red-50 px-2.5 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100 dark:bg-red-950/40 dark:text-red-300">
                                        🗑️
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center">
                                <div class="flex flex-col items-center gap-3 text-gray-400">
                                    <span class="text-4xl">📋</span>
                                    <p class="text-sm font-medium">No hay cuestionarios creados aún.</p>
                                    <button wire:click="goCreate"
                                        class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-white hover:bg-amber-400">
                                        Crear el Primer Examen
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            @if($quizzes->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $quizzes->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════
         PASO 1 — CREAR CUESTIONARIO (Configuración + Partes)
    ═══════════════════════════════════════════════════════════ --}}
    @if($step === 'create')
        <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
            <div class="flex items-center gap-4 mb-6">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-amber-500 text-xs font-bold text-white">1</span>
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $editingActivityId ? 'Editar Examen: Nombre, Instrucciones, Partes y Horarios' : 'Configuración, Temporizador y Partes del Examen' }}
                    </span>
                </div>
                <div class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></div>
                <div class="flex items-center gap-2 opacity-50">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-gray-300 text-xs font-bold text-gray-500">2</span>
                    <span class="text-sm font-semibold text-gray-500">10 Tipos de Preguntas</span>
                </div>
            </div>

            <form wire:submit.prevent="saveQuiz" class="space-y-6">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Nombre del Cuestionario / Examen <span class="text-red-500">*</span>
                    </label>
                    <input type="text" wire:model="quizTitle"
                        placeholder="Ej: Examen Parcial Unidad 1, Evaluación Final por Bloques..."
                        class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:border-amber-500 focus:ring-amber-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        required>
                    @error('quizTitle') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Instrucciones del Examen 
                    </label>
                    <x-summernote model="quizDescription" placeholder="Redacta aquí las instrucciones del examen, criterios de evaluación, imágenes o tablas..." height="130" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Categoría / Asignatura (Curso) <span class="text-red-500">*</span>
                        </label>
                        <select wire:model.live="selectedCourseId"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}">
                                    {{ $c->category->name ?? 'Sin Categoría' }} — {{ $c->fullname }} ({{ $c->shortname }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Tema / Sección del Curso <span class="text-red-500">*</span>
                        </label>
                        <select wire:model="selectedSectionId"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            @forelse($sections as $sec)
                                <option value="{{ $sec->id }}">{{ $sec->title }}</option>
                            @empty
                                <option value="">— Sin secciones —</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                {{-- ESTRUCTURA POR PARTES DEL EXAMEN --}}
                <div class="rounded-2xl border-2 border-indigo-200 bg-indigo-50/40 p-5 dark:border-indigo-800 dark:bg-indigo-950/20">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                        <div>
                            <h4 class="text-sm font-extrabold text-indigo-900 dark:text-indigo-300 flex items-center gap-2">
                                🧩 Estructura por Partes del Examen
                            </h4>
                            <p class="text-xs text-indigo-700/80 dark:text-indigo-400">
                                Ej: Parte 1: 5 preguntas, Parte 2: 7 preguntas, Parte 3: 3 preguntas (Total: 15 preguntas).
                            </p>
                        </div>

                        <button type="button" wire:click="addExamPart"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-bold text-white shadow hover:bg-indigo-500 shrink-0">
                            ➕ Añadir Parte
                        </button>
                    </div>

                    <div class="space-y-3">
                        @foreach($partsConfig as $idx => $part)
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center rounded-xl bg-white p-3.5 shadow-sm border border-indigo-100 dark:bg-gray-800 dark:border-gray-700">
                                <div class="sm:col-span-1 flex items-center justify-center">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-600 text-xs font-extrabold text-white">
                                        {{ $idx + 1 }}
                                    </span>
                                </div>

                                <div class="sm:col-span-4">
                                    <label class="block text-[10px] font-bold uppercase text-gray-400">Nombre de la Parte</label>
                                    <input type="text" wire:model.live="partsConfig.{{ $idx }}.title"
                                        class="mt-0.5 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-semibold dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                        required>
                                </div>

                                <div class="sm:col-span-4">
                                    <label class="block text-[10px] font-bold uppercase text-gray-400">Subtítulo / Tema</label>
                                    <input type="text" wire:model.live="partsConfig.{{ $idx }}.description"
                                        class="mt-0.5 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold uppercase text-indigo-600 dark:text-indigo-400">N° de Preguntas</label>
                                    <input type="number" min="1" max="100" wire:model.live="partsConfig.{{ $idx }}.target_questions"
                                        class="mt-0.5 w-full rounded-lg border border-indigo-300 bg-indigo-50/40 px-3 py-1.5 text-sm font-extrabold text-center text-indigo-900 dark:border-indigo-700 dark:bg-gray-700 dark:text-white"
                                        required>
                                </div>

                                <div class="sm:col-span-1 flex justify-end">
                                    @if(count($partsConfig) > 1)
                                        <button type="button" wire:click="removeExamPart({{ $idx }})"
                                            class="rounded-lg bg-red-50 p-2 text-xs font-bold text-red-600 hover:bg-red-100">
                                            🗑️
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @php
                        $totalPreguntasPlan = collect($partsConfig)->sum(fn($p) => (int) ($p['target_questions'] ?? 0));
                        $desgloseTexto = collect($partsConfig)->map(fn($p) => ($p['title'] ?: 'Parte') . ': ' . ((int)($p['target_questions'] ?? 0)) . ' preg.')->join(' + ');
                    @endphp
                    <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-white shadow-sm">
                        <div class="text-xs font-medium">
                            📋 <strong>Desglose:</strong> {{ $desgloseTexto }}
                        </div>
                        <div class="text-sm font-extrabold">
                            🎯 Total del Examen: {{ $totalPreguntasPlan }} preguntas
                        </div>
                    </div>
                </div>

                {{-- Temporizador y Calificación --}}
                <div class="rounded-xl bg-amber-50/50 border border-amber-200 p-4 dark:bg-amber-950/20 dark:border-amber-900/40 space-y-4">
                    <h4 class="text-xs font-bold uppercase text-amber-800 dark:text-amber-300">⏱️ Temporizador, Calificación y Modalidad de Pago</h4>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">⏱️ Temporizador (min) *</label>
                            <input type="number" wire:model="timeLimit" min="1" max="300"
                                class="w-full rounded-xl border border-amber-400 bg-white px-3 py-2 text-sm font-bold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Intentos Permitidos</label>
                            <input type="number" wire:model="attemptsAllowed" min="1" max="10"
                                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nota Máxima (pts)</label>
                            <input type="number" wire:model="maxGrade" min="1"
                                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nota Aprobatoria (%)</label>
                            <input type="number" wire:model="passingScore" min="0" max="100"
                                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                    </div>

                    {{-- Fecha y Hora de Apertura y Cierre del Examen --}}
                    <div class="pt-3 border-t border-amber-200 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                📅 {{ __('Fecha y Hora de Apertura del Examen') }}
                            </label>
                            <input type="datetime-local" wire:model="timeOpen"
                                class="w-full rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm font-semibold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <p class="mt-1 text-[11px] text-gray-500">{{ __('Opcional: define desde cuándo pueden ingresar los estudiantes.') }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                ⏰ {{ __('Fecha y Hora de Cierre del Examen') }}
                            </label>
                            <input type="datetime-local" wire:model="timeClose"
                                class="w-full rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm font-semibold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <p class="mt-1 text-[11px] text-gray-500">{{ __('Opcional: define hasta cuándo estará habilitado el examen.') }}</p>
                        </div>
                    </div>

                    {{-- Aleatorización de Preguntas y/o Respuestas --}}
                    <div class="pt-3 border-t border-amber-200 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-2.5 rounded-xl bg-white/80 dark:bg-gray-800/60 border border-amber-200 p-3 cursor-pointer">
                            <input type="checkbox" wire:model="shuffleQuestions" class="mt-0.5 rounded text-indigo-600 h-4 w-4">
                            <div>
                                <div class="text-xs font-extrabold text-gray-900 dark:text-white">🔀 {{ __('Aleatorizar orden de preguntas') }}</div>
                                <div class="text-[11px] text-gray-500">{{ __('Cada estudiante recibe las preguntas en orden diferente.') }}</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 rounded-xl bg-white/80 dark:bg-gray-800/60 border border-amber-200 p-3 cursor-pointer">
                            <input type="checkbox" wire:model="shuffleAnswers" class="mt-0.5 rounded text-indigo-600 h-4 w-4">
                            <div>
                                <div class="text-xs font-extrabold text-gray-900 dark:text-white">🔀 {{ __('Aleatorizar opciones de respuesta') }}</div>
                                <div class="text-[11px] text-gray-500">{{ __('Mezcla el orden de las alternativas (A, B, C, D) por alumno.') }}</div>
                            </div>
                        </label>
                    </div>

                    <!-- Configuración de Examen de Pago -->
                    <div class="pt-3 border-t border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model.live="isPaid" class="rounded text-indigo-600 h-5 w-5">
                                <span class="text-sm font-extrabold text-gray-900">
                                    💲 Este es un Examen de Pago (El estudiante debe pagar para poder realizarlo)
                                </span>
                            </label>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Si activas esta opción, el alumno solo podrá acceder cuando su pago esté habilitado en el módulo <strong>Pagos de Exámenes</strong>.
                            </p>
                        </div>

                        @if($isPaid)
                            <div class="w-full sm:w-56 shrink-0">
                                <label class="block text-xs font-extrabold text-indigo-900 mb-1">Valor del Examen ($) *</label>
                                <input type="number" step="0.01" wire:model="price" min="0"
                                    class="w-full rounded-xl border-2 border-indigo-500 bg-white px-3 py-2 text-sm font-extrabold text-indigo-900">
                            </div>
                        @endif
                    </div>

                    <!-- Habilitar o Deshabilitar mostrar Calificación Obtenida (pts) al Estudiante -->
                    <div class="pt-3 border-t border-amber-200 space-y-3">
                        <div>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="showScoreToStudent" class="rounded text-emerald-600 h-5 w-5">
                                <span class="text-sm font-extrabold text-gray-900">
                                    👁️ Mostrar "Calificación Obtenida (pts)" al estudiante al finalizar el examen
                                </span>
                            </label>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Si desmarcas esta opción, el estudiante enviará su examen pero no verá el puntaje obtenido en pantalla.
                            </p>
                        </div>

                        <div class="pt-2 border-t border-amber-200/70">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="showReviewToStudent" class="rounded text-indigo-600 h-5 w-5">
                                <span class="text-sm font-extrabold text-gray-900">
                                    📋 {{ __('Permitir al estudiante ver las preguntas y respuestas al finalizar el examen') }}
                                </span>
                            </label>
                            <p class="text-xs text-gray-500 mt-0.5">
                                {{ __('Por defecto está desactivado por seguridad. El Administrador/Docente siempre podrá revisar el detalle completo de cada estudiante.') }}
                            </p>
                        </div>

                        <div class="pt-2 border-t border-amber-200/70">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="enableAntiCheat" class="rounded text-indigo-600 h-5 w-5">
                                <span class="text-sm font-extrabold text-indigo-950">
                                    🛡️ Activar Seguridad Anti-Copia, Anti-Traducción y Expulsión al Cambiar de Ventana / IA
                                </span>
                            </label>
                            <p class="text-xs text-gray-600 mt-0.5">
                                Bloquea copiar texto, clic derecho, traducción automática del navegador, y <strong>saca automáticamente al estudiante del examen si minimiza o cambia a otra página/IA</strong>, mostrándole una advertencia al volver a ingresar.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" wire:click="goBack"
                        class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-amber-500 px-6 py-2.5 text-xs font-bold text-white shadow hover:bg-amber-400">
                        {{ $editingActivityId ? '💾 Guardar Cambios del Examen' : 'Guardar y Pasar a Crear Preguntas →' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════
         PASO 2 — 10 TIPOS DE PREGUNTAS MOODLE 1.9 + SUMMERNOTE + RETROALIMENTACIÓN
    ═══════════════════════════════════════════════════════════ --}}
    @if($step === 'questions')
        @php
            $plannedTotal = collect($partsConfig)->sum(fn($p) => (int) ($p['target_questions'] ?? 0));
            $loadedTotal  = $currentQuiz?->questions?->count() ?? 0;
            $activeTypeMeta = $moodleTypes[$questionType] ?? $moodleTypes['multiple_choice'];
        @endphp

        {{-- Selector de Parte del Examen --}}
        <div class="rounded-2xl bg-white p-5 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
                <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                    🧩 1. Selecciona la Parte del Examen donde se agregará la pregunta:
                </h3>
                <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-extrabold text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300">
                    Total Cargado: {{ $loadedTotal }} de {{ $plannedTotal }} preguntas
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach($partsConfig as $part)
                    @php
                        $pNum = (int) $part['number'];
                        $pTarget = (int) ($part['target_questions'] ?? 0);
                        $pCount = $currentQuiz?->questions?->where('pivot.part_number', $pNum)->count() ?? 0;
                        $isComplete = $pCount >= $pTarget && $pTarget > 0;
                        $isSelected = (int) $selectedPartNumber === $pNum;
                    @endphp
                    <button type="button"
                        wire:click="$set('selectedPartNumber', {{ $pNum }})"
                        class="flex flex-col justify-between rounded-xl border-2 p-3.5 text-left transition
                            {{ $isSelected
                                ? 'border-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/40 dark:border-indigo-400 shadow-sm'
                                : 'border-gray-200 hover:border-indigo-300 dark:border-gray-700' }}">
                        <div class="flex items-center justify-between w-full">
                            <span class="text-xs font-extrabold uppercase {{ $isSelected ? 'text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300' }}">
                                {{ $part['title'] }}
                            </span>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-bold
                                {{ $isComplete ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $pCount }} / {{ $pTarget }} preg.
                            </span>
                        </div>
                        @if(!empty($part['description']))
                            <p class="mt-1 text-[11px] text-gray-500 truncate">{{ $part['description'] }}</p>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            {{-- Panel Izquierdo (7 cols): Creador de los 10 Tipos de Preguntas Moodle 1.9 --}}
            <div class="lg:col-span-7 space-y-5">
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                    @php
                        $activePartObj = collect($partsConfig)->firstWhere('number', (int) $selectedPartNumber);
                    @endphp

                    {{-- Catálogo Visual de los 10 Tipos de Preguntas Moodle 1.9 --}}
                    <div class="mb-5">
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-2">
                            🎯 2. Elige el Tipo de Pregunta:
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                            @foreach($moodleTypes as $typeKey => $meta)
                                <button type="button"
                                    wire:click="$set('questionType', '{{ $typeKey }}')"
                                    class="flex flex-col items-center justify-center rounded-xl border-2 p-2.5 text-center transition
                                        {{ $questionType === $typeKey
                                            ? 'border-indigo-600 bg-indigo-50 text-indigo-800 shadow-sm dark:bg-indigo-950/60 dark:border-indigo-400 dark:text-indigo-200'
                                            : 'border-gray-200 hover:border-indigo-300 text-gray-600 dark:border-gray-700 dark:text-gray-300' }}">
                                    <span class="text-xl">{{ $meta['icon'] }}</span>
                                    <span class="mt-1 text-[11px] font-bold leading-tight">{{ $meta['badge'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        {{-- Banner explicativo del tipo seleccionado --}}
                        <div class="mt-3 rounded-xl bg-indigo-50/70 border border-indigo-200 px-4 py-2.5 text-xs text-indigo-900 dark:bg-indigo-950/40 dark:border-indigo-800 dark:text-indigo-200 flex items-center justify-between gap-3">
                            <div>
                                <strong>{{ $activeTypeMeta['icon'] }} {{ $activeTypeMeta['label'] }}:</strong>
                                {{ $activeTypeMeta['description'] }}
                            </div>
                        </div>
                    </div>

                    @error('questionText') <div class="rounded-xl bg-red-50 p-3 text-xs font-bold text-red-700 mb-3">{{ $message }}</div> @enderror
                    @error('options.0.text') <div class="rounded-xl bg-red-50 p-3 text-xs font-bold text-red-700 mb-3">{{ $message }}</div> @enderror

                    <form wire:submit.prevent="saveQuestion" class="space-y-5">
                        {{-- Parte y Puntaje --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Parte del Examen Destino</label>
                                <select wire:model.live="selectedPartNumber"
                                    class="w-full rounded-xl border border-indigo-300 bg-indigo-50/40 px-3 py-2 text-sm font-bold text-indigo-900 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    @foreach($partsConfig as $part)
                                        <option value="{{ $part['number'] }}">
                                            {{ $part['title'] }} (Meta: {{ $part['target_questions'] }} preg.)
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Puntaje (pts) {{ $questionType === 'description' ? '(Descripción = 0 pts)' : '*' }}
                                </label>
                                <input type="number" step="0.5" min="0" wire:model="questionPoints"
                                    {{ $questionType === 'description' ? 'disabled' : '' }}
                                    class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm font-bold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            </div>
                        </div>

                        {{-- Ayuda rápida para Cloze antes del Summernote --}}
                        @if($questionType === 'cloze')
                            <div class="rounded-xl border border-purple-200 bg-purple-50/60 p-3.5 dark:border-purple-800 dark:bg-purple-950/30">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                    <div class="text-xs font-extrabold text-purple-900 dark:text-purple-200">
                                        🧩 Asistente de Respuestas Incrustadas (Cloze):
                                    </div>
                                    <label class="flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 dark:text-emerald-300 cursor-pointer bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-1 rounded-lg border border-emerald-200">
                                        <input type="checkbox" wire:model.live="keepOptionsForNext" class="rounded border-emerald-400 text-emerald-600">
                                        🔁 {{ __('Mantener opciones para la siguiente pregunta (KET A2)') }}
                                    </label>
                                </div>
                                <p class="text-[11px] text-purple-700 dark:text-purple-300 mb-2">
                                    Inserta huecos dentro de tu texto usando estos botones o escribiendo <code>{1:SHORTANSWER:=París}</code>, <code>{1:MULTICHOICE:=Correcta~Incorrecta}</code> o <code>{1:NUMERICAL:=10:0.5}</code>:
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="insertClozeSnippet('multichoice')"
                                        class="rounded-lg bg-purple-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-purple-500">
                                        + Insertar Desplegable {1:MULTICHOICE:...}
                                    </button>
                                    <button type="button" wire:click="insertClozeSnippet('shortanswer')"
                                        class="rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-indigo-500">
                                        + Insertar Hueco Texto {1:SHORTANSWER:...}
                                    </button>
                                    <button type="button" wire:click="insertClozeSnippet('numerical')"
                                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-500">
                                        + Insertar Hueco Numérico {1:NUMERICAL:...}
                                    </button>
                                </div>
                            </div>
                        @endif

                        {{-- Enunciado con Summernote --}}
                        @php $isKetActive = in_array($questionType, ['multiple_choice', 'true_false', 'matching', 'cloze'], true) && $keepOptionsForNext; @endphp
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                📝 {{ $isKetActive ? __('Contexto / Imagen / GIF e Instrucciones (se conserva entre preguntas KET A2)') : __('Enunciado de la Pregunta') }} <span class="text-red-500">*</span>
                            </label>
                            <x-summernote
                                id="sn_question_text"
                                model="questionText"
                                placeholder="Escribe el enunciado aquí... Puedes insertar imágenes, poner negritas, centrar o alinear texto."
                                height="170"
                            />
                        </div>

                        @if($isKetActive)
                            <div class="rounded-xl border-2 border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30 p-4 space-y-1.5">
                                <label class="block text-xs font-extrabold text-emerald-900 dark:text-emerald-200">
                                    ❓ {{ __('Pregunta específica (Modo KET A2 — escribe aquí la pregunta 1, 2, 3...)') }}
                                </label>
                                <input type="text" wire:model="ketSubQuestion"
                                    placeholder="{{ __('Ej: 1. Who travels to school by bus? (Al guardar, arriba se conserva la imagen/instrucciones y abajo las opciones)') }}"
                                    class="w-full rounded-xl border border-emerald-300 bg-white px-3.5 py-2.5 text-sm font-bold text-gray-900 focus:border-emerald-500 focus:ring-emerald-500 dark:bg-gray-800 dark:border-emerald-700 dark:text-white">
                                <p class="text-[11px] text-emerald-800 dark:text-emerald-300">
                                    💡 {{ __('Al guardar cada pregunta, se conserva la imagen/GIF e instrucciones de arriba y las opciones de abajo; solo se limpia este campo para escribir la siguiente pregunta.') }}
                                </p>
                            </div>
                        @endif

                        {{-- ── CONFIGURACIÓN ESPECÍFICA SEGÚN EL TIPO DE PREGUNTA MOODLE 1.9 ── --}}

                        {{-- TIPO 1 Y 2: OPCIÓN MÚLTIPLE Y VERDADERO / FALSO --}}
                        @if($questionType === 'multiple_choice' || $questionType === 'true_false')
                            <div class="rounded-xl border border-gray-200 bg-gray-50/60 p-4 dark:border-gray-700 dark:bg-gray-900/40 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                        ✅ {{ __('Alternativas y Retroalimentación por Opción') }}
                                    </label>
                                    <div class="flex flex-wrap items-center gap-3">
                                        @if($questionType === 'multiple_choice')
                                            <label class="flex items-center gap-1.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300 cursor-pointer">
                                                <input type="checkbox" wire:model.live="multipleAnswersAllowed" class="rounded border-gray-300 text-indigo-600">
                                                {{ __('Permitir varias respuestas correctas') }}
                                            </label>
                                            <label class="flex items-center gap-1.5 text-xs font-semibold text-amber-800 dark:text-amber-300 cursor-pointer">
                                                <input type="checkbox" wire:model="questionShuffleAnswers" class="rounded border-amber-400 text-amber-600">
                                                🔀 {{ __('Aleatorizar opciones en esta pregunta') }}
                                            </label>
                                        @endif
                                        <label class="flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 dark:text-emerald-300 cursor-pointer bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-1 rounded-lg border border-emerald-200">
                                            <input type="checkbox" wire:model.live="keepOptionsForNext" class="rounded border-emerald-400 text-emerald-600">
                                            🔁 {{ __('Mantener opciones para la siguiente pregunta (KET A2)') }}
                                        </label>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    @foreach($options as $index => $opt)
                                        <div class="rounded-xl border p-3 transition {{ $opt['is_correct'] ? 'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/20' : 'border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800' }}">
                                            <div class="flex items-center gap-2.5">
                                                <button type="button"
                                                    wire:click="setCorrectOption('{{ $opt['id'] }}')"
                                                    class="shrink-0 h-6 w-6 rounded-full border-2 flex items-center justify-center transition
                                                        {{ $opt['is_correct'] ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-gray-300 hover:border-emerald-400' }}">
                                                    @if($opt['is_correct']) ✓ @endif
                                                </button>

                                                <span class="text-xs font-mono font-extrabold text-gray-600 dark:text-gray-300 w-8 shrink-0">
                                                    {{ strtoupper($opt['id']) }})
                                                </span>

                                                <input type="text"
                                                    wire:model="options.{{ $index }}.text"
                                                    {{ $questionType === 'true_false' ? 'readonly' : '' }}
                                                    placeholder="Texto de la opción {{ strtoupper($opt['id']) }}"
                                                    class="flex-1 rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium dark:border-gray-600 dark:bg-gray-700 dark:text-white">

                                                @if($opt['is_correct'])
                                                    <span class="shrink-0 rounded-full bg-emerald-600 px-2.5 py-0.5 text-[10px] font-bold text-white">
                                                        ✓ {{ __('Correcta') }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if($questionType === 'multiple_choice')
                                                <div class="mt-2 pl-10 flex flex-wrap items-center gap-2">
                                                    <label class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50/70 px-2.5 py-1 text-[11px] font-bold text-indigo-800 hover:bg-indigo-100 cursor-pointer">
                                                        🖼️ {{ __('Imagen opcional') }}
                                                        <input type="file" wire:model="optionImageUploads.{{ $index }}" accept="image/jpeg,image/png,image/gif,image/webp" class="hidden">
                                                    </label>
                                                    @php
                                                        $optPreview = !empty($optionImageUploads[$index])
                                                            ? $optionImageUploads[$index]->temporaryUrl()
                                                            : (!empty($opt['image']) ? $opt['image'] : null);
                                                    @endphp
                                                    @if($optPreview)
                                                        <div class="inline-flex items-center gap-1.5 bg-white border border-gray-200 rounded-lg p-1 shadow-sm">
                                                            <img src="{{ $optPreview }}" alt="Opción {{ strtoupper($opt['id']) }}" class="h-10 w-auto max-w-[90px] object-contain rounded">
                                                            <button type="button" wire:click="removeMcOptionImage({{ $index }})"
                                                                class="text-red-600 hover:text-red-800 text-xs font-extrabold px-1" title="{{ __('Quitar imagen') }}">✕</button>
                                                        </div>
                                                    @endif
                                                    @error("optionImageUploads.{$index}") <span class="text-[11px] text-red-600">{{ $message }}</span> @enderror
                                                </div>
                                            @endif

                                            <div class="mt-2 pl-10">
                                                <input type="text"
                                                    wire:model="options.{{ $index }}.feedback"
                                                    placeholder="💡 Retroalimentación específica para esta opción..."
                                                    class="w-full rounded-lg border border-dashed border-gray-300 bg-gray-50 px-3 py-1 text-xs text-gray-600 dark:border-gray-600 dark:bg-gray-700/50 dark:text-gray-300">
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                @if($questionType === 'multiple_choice')
                                    <button type="button" wire:click="addMcOption"
                                        class="text-xs font-bold text-indigo-600 hover:underline">
                                        + Añadir otra opción
                                    </button>
                                @endif
                            </div>
                        @endif

                        {{-- TIPO 3: RESPUESTA CORTA (SHORT ANSWER) --}}
                        @if($questionType === 'short_answer')
                            <div class="rounded-xl border border-blue-200 bg-blue-50/40 p-4 dark:border-blue-800 dark:bg-blue-950/20 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="text-xs font-extrabold text-blue-900 dark:text-blue-200">🔤 Respuestas Cortas Aceptadas</h4>
                                        <p class="text-[11px] text-blue-700 dark:text-blue-300">Puedes usar el carácter comodín <code>*</code> (ej: <code>*síntesis*</code>).</p>
                                    </div>
                                    <label class="flex items-center gap-1.5 text-xs font-semibold text-blue-900 dark:text-blue-200 cursor-pointer">
                                        <input type="checkbox" wire:model="shortAnswerCaseSensitive" class="rounded border-gray-300 text-blue-600">
                                        Diferenciar Mayús/Minús
                                    </label>
                                </div>

                                @foreach($shortAnswers as $idx => $ans)
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 rounded-xl bg-white p-3 border border-blue-100 dark:bg-gray-800 dark:border-gray-700">
                                        <div class="sm:col-span-5">
                                            <label class="block text-[10px] font-bold uppercase text-gray-400">Respuesta Aceptada {{ $idx + 1 }}</label>
                                            <input type="text" wire:model="shortAnswers.{{ $idx }}.text"
                                                placeholder="Ej: Fotosíntesis"
                                                class="mt-0.5 w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm font-semibold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[10px] font-bold uppercase text-gray-400">% Nota</label>
                                            <select wire:model="shortAnswers.{{ $idx }}.grade_fraction"
                                                class="mt-0.5 w-full rounded-lg border border-gray-300 px-2 py-1.5 text-xs font-bold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                                <option value="100">100%</option>
                                                <option value="80">80%</option>
                                                <option value="50">50%</option>
                                            </select>
                                        </div>
                                        <div class="sm:col-span-5">
                                            <label class="block text-[10px] font-bold uppercase text-gray-400">Retroalimentación</label>
                                            <input type="text" wire:model="shortAnswers.{{ $idx }}.feedback"
                                                placeholder="¡Excelente respuesta!"
                                                class="mt-0.5 w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        </div>
                                    </div>
                                @endforeach

                                <button type="button" wire:click="addShortAnswerRow" class="text-xs font-bold text-blue-700 hover:underline">
                                    + Añadir otra variante de respuesta aceptada
                                </button>
                            </div>
                        @endif

                        {{-- TIPO 4: NUMÉRICA (NUMERICAL) --}}
                        @if($questionType === 'numerical')
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4 dark:border-emerald-800 dark:bg-emerald-950/20 space-y-3">
                                <h4 class="text-xs font-extrabold text-emerald-900 dark:text-emerald-200">
                                    🔢 Configuración de Respuesta Numérica y Margen de Error (Tolerancia)
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Valor Numérico Exacto *</label>
                                        <input type="text" wire:model="numericalAnswer" placeholder="Ej: 9.81 o 3.1416"
                                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-bold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Error Aceptado (± Tolerancia)</label>
                                        <input type="text" wire:model="numericalTolerance" placeholder="Ej: 0.05"
                                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Unidad (Opcional)</label>
                                        <input type="text" wire:model="numericalUnit" placeholder="Ej: m/s², kg, cm"
                                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Retroalimentación específica del cálculo</label>
                                    <input type="text" wire:model="numericalFeedback" placeholder="Recuerda aplicar la fórmula..."
                                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                </div>
                            </div>
                        @endif

                        {{-- TIPO 5: CALCULADA (CALCULATED) --}}
                        @if($questionType === 'calculated')
                            <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 dark:border-indigo-800 dark:bg-indigo-950/20 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="text-xs font-extrabold text-indigo-900 dark:text-indigo-200">
                                            🧮 Pregunta Calculada con Comodines <code>{a}</code>, <code>{b}</code>
                                        </h4>
                                        <p class="text-[11px] text-indigo-700 dark:text-indigo-300">
                                            Usa variables como <code>{a}</code> y <code>{b}</code> en el enunciado de arriba y escribe abajo la fórmula matemática.
                                        </p>
                                    </div>
                                    <button type="button" wire:click="detectCalculatedWildcards"
                                        class="rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-indigo-500">
                                        🔄 Generar Valores de Comodines
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Fórmula de la Respuesta Correcta *</label>
                                        <input type="text" wire:model.live="calculatedFormula" placeholder="Ej: ({a} * {b}) / 2"
                                            class="mt-1 w-full rounded-lg border border-indigo-300 px-3 py-2 text-sm font-mono font-bold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Tolerancia (±)</label>
                                        <input type="text" wire:model="calculatedTolerance" placeholder="0.1"
                                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    @foreach($calculatedWildcards as $varName => $cfg)
                                        <div class="grid grid-cols-4 gap-2 items-center rounded-lg bg-white p-2.5 border border-indigo-100 text-xs dark:bg-gray-800 dark:border-gray-700">
                                            <span class="font-mono font-extrabold text-indigo-700">Comodín &#123;{{ $varName }}&#125;</span>
                                            <div>
                                                <span class="text-[10px] text-gray-400">Mín:</span>
                                                <input type="number" wire:model.live="calculatedWildcards.{{ $varName }}.min" class="w-16 rounded border border-gray-300 px-1.5 py-0.5 text-xs">
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-400">Máx:</span>
                                                <input type="number" wire:model.live="calculatedWildcards.{{ $varName }}.max" class="w-16 rounded border border-gray-300 px-1.5 py-0.5 text-xs">
                                            </div>
                                            <div>
                                                <span class="text-[10px] text-gray-400">Valor actual:</span>
                                                <input type="number" step="0.1" wire:model.live="calculatedWildcards.{{ $varName }}.sample" class="w-16 rounded border border-indigo-300 bg-indigo-50 px-1.5 py-0.5 text-xs font-bold">
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- TIPO 6 Y 8: EMPAREJAMIENTO (MATCHING) Y EMPAREJAMIENTO ALEATORIO --}}
                        @if($questionType === 'matching' || $questionType === 'random_short_answer_matching')
                            <div class="rounded-xl border border-purple-200 bg-purple-50/40 p-4 dark:border-purple-800 dark:bg-purple-950/20 space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <h4 class="text-xs font-extrabold text-purple-900 dark:text-purple-200">
                                            🔗 Pares de Emparejamiento (Premisa → Respuesta Correcta)
                                        </h4>
                                        <p class="text-[11px] text-purple-700 dark:text-purple-300">
                                            El alumno verá las premisas a la izquierda y deberá elegir la respuesta correcta en un menú desplegable. (Puedes dejar una premisa vacía con respuesta para crear un distractor).
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <label class="flex items-center gap-1.5 text-xs font-semibold text-amber-800 dark:text-amber-300 cursor-pointer">
                                            <input type="checkbox" wire:model="questionShuffleAnswers" class="rounded border-amber-400 text-amber-600">
                                            🔀 {{ __('Aleatorizar opciones en esta pregunta') }}
                                        </label>
                                        <label class="flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 dark:text-emerald-300 cursor-pointer bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-1 rounded-lg border border-emerald-200">
                                            <input type="checkbox" wire:model.live="keepOptionsForNext" class="rounded border-emerald-400 text-emerald-600">
                                            🔁 {{ __('Mantener opciones para la siguiente pregunta (KET A2)') }}
                                        </label>
                                    </div>
                                </div>

                                @foreach($matchingPairs as $idx => $pair)
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center rounded-xl bg-white p-2.5 border border-purple-100 dark:bg-gray-800 dark:border-gray-700">
                                        <div class="sm:col-span-5">
                                            <input type="text" wire:model="matchingPairs.{{ $idx }}.stem"
                                                placeholder="Pregunta / Premisa {{ $idx + 1 }} (ej: Capital de Francia)"
                                                class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-semibold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        </div>
                                        <div class="sm:col-span-1 text-center font-bold text-purple-600">➔</div>
                                        <div class="sm:col-span-5">
                                            <input type="text" wire:model="matchingPairs.{{ $idx }}.answer"
                                                placeholder="Respuesta Correcta {{ $idx + 1 }} (ej: París)"
                                                class="w-full rounded-lg border border-emerald-300 bg-emerald-50/30 px-2.5 py-1.5 text-xs font-bold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        </div>
                                        <div class="sm:col-span-1 text-right">
                                            @if(count($matchingPairs) > 2)
                                                <button type="button" wire:click="removeMatchingPair({{ $idx }})" class="text-red-500 text-xs font-bold">✕</button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <span class="text-[11px] font-bold text-purple-900 dark:text-purple-200">
                                        Total: <strong>{{ count($matchingPairs) + count($matchingExtraStems) }} pregunta(s)</strong> y <strong>{{ count($matchingPairs) + count($matchingDistractors) }} opción(es) de respuesta</strong>
                                    </span>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" wire:click="addMatchingPair"
                                            class="px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold">
                                            + {{ __('Añadir Pregunta / Par') }}
                                        </button>
                                        <button type="button" wire:click="addMatchingExtraStem"
                                            class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold">
                                            + {{ __('Añadir Opción de Pregunta Extra') }}
                                        </button>
                                        <button type="button" wire:click="addMatchingDistractor"
                                            class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">
                                            + {{ __('Añadir Opción de Respuesta Extra') }}
                                        </button>
                                    </div>
                                </div>

                                @if(count($matchingExtraStems) > 0)
                                    <div class="pt-3 border-t border-sky-200 space-y-2">
                                        <div class="text-[11px] font-extrabold text-sky-900 dark:text-sky-300">
                                            ❓ {{ __('Opciones de Pregunta Extra (Premisas adicionales):') }}
                                        </div>
                                        @foreach($matchingExtraStems as $eIdx => $extraStem)
                                            <div class="flex items-center gap-2">
                                                <input type="text" wire:model="matchingExtraStems.{{ $eIdx }}"
                                                    placeholder="{{ __('Pregunta extra') }} {{ $eIdx + 1 }}..."
                                                    class="flex-1 rounded-lg border border-sky-300 bg-sky-50/40 px-2.5 py-1.5 text-xs font-semibold dark:bg-gray-800 dark:border-sky-700 dark:text-white">
                                                <button type="button" wire:click="removeMatchingExtraStem({{ $eIdx }})" class="text-red-500 font-bold text-xs px-2">✕</button>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if(count($matchingDistractors) > 0)
                                    <div class="pt-3 border-t border-purple-200 space-y-2">
                                        <label class="block text-xs font-extrabold text-amber-800 dark:text-amber-300">
                                            Opciones de Respuesta Adicionales / Distractores (ej: para tener 5 preguntas y 8 respuestas):
                                        </label>
                                        @foreach($matchingDistractors as $dIdx => $dist)
                                            <div class="flex items-center gap-2">
                                                <input type="text" wire:model="matchingDistractors.{{ $dIdx }}"
                                                    placeholder="Opción distractora {{ $dIdx + 1 }} (ej: Roma, Madrid, Lisboa...)"
                                                    class="flex-1 rounded-lg border border-amber-300 bg-amber-50/40 px-3 py-1.5 text-xs font-semibold dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                                <button type="button" wire:click="removeMatchingDistractor({{ $dIdx }})"
                                                    class="px-2 py-1 text-red-600 hover:bg-red-50 rounded-lg text-xs font-bold">✕</button>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- TIPO 9: ENSAYO (ESSAY) --}}
                        @if($questionType === 'essay')
                            <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-4 dark:border-amber-800 dark:bg-amber-950/20 space-y-3">
                                <h4 class="text-xs font-extrabold text-amber-900 dark:text-amber-200">
                                    ✍️ Configuración de Pregunta de Ensayo (Desarrollo Abierto)
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Tamaño del cuadro de respuesta (líneas)</label>
                                        <select wire:model="essayLines" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                            <option value="5">5 líneas</option>
                                            <option value="10">10 líneas</option>
                                            <option value="15">15 líneas</option>
                                            <option value="25">25 líneas</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Criterio / Guía para calificación</label>
                                        <input type="text" wire:model="essayGraderInfo" placeholder="Criterios o puntos clave que debe incluir el alumno..."
                                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-1.5 text-xs dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- VIDEO DE APOYO OPCIONAL (YOUTUBE / VIMEO / MP4) --}}
                        <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 dark:border-indigo-800/60 dark:bg-indigo-950/20 space-y-2.5">
                            <label class="block text-xs font-extrabold text-indigo-900 dark:text-indigo-200">
                                🎬 {{ __('Video de Apoyo (Opcional: YouTube, Vimeo o subir MP4/WebM)') }}
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <input type="text" wire:model="questionVideoUrl" placeholder="https://www.youtube.com/watch?v=..."
                                    class="w-full rounded-xl border-gray-300 text-xs dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <div>
                                    <input type="file" wire:model="questionVideoUpload" accept="video/mp4,video/webm,video/ogg"
                                        class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                                    <div wire:loading wire:target="questionVideoUpload" class="text-[11px] font-bold text-indigo-700 mt-1">
                                        ⏳ Subiendo video...
                                    </div>
                                    @error('questionVideoUpload') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <label class="inline-flex items-center gap-2 pt-1 cursor-pointer select-none">
                                <input type="checkbox" wire:model="questionRequireVideoWatch" class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-xs font-bold text-indigo-900 dark:text-indigo-200">
                                    🔒 {{ __('Requerir ver el video completo antes de habilitar las preguntas') }}
                                </span>
                            </label>
                        </div>

                        {{-- RETROALIMENTACIÓN GENERAL CON SUMMERNOTE --}}
                        <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-4 dark:border-amber-800/60 dark:bg-amber-950/20">
                            <label class="block text-xs font-bold text-amber-900 dark:text-amber-300 mb-1">
                                💡 Retroalimentación General de la Pregunta (Explicación / Solución)
                            </label>
                            <x-summernote
                                id="sn_general_feedback"
                                model="generalFeedback"
                                placeholder="Escribe la retroalimentación o explicación detallada que verá el alumno al terminar el examen..."
                                height="110"
                            />
                        </div>

                        @if($editingQuestionId)
                            <div class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 flex items-center justify-between text-xs font-bold text-indigo-900">
                                <span>✏️ {{ __('Editando pregunta seleccionada') }} (#{{ $editingQuestionId }})</span>
                                <button type="button" wire:click="cancelEditQuestion" class="text-indigo-700 hover:underline font-extrabold">
                                    {{ __('Cancelar edición') }}
                                </button>
                            </div>
                        @endif

                        <div class="flex items-center gap-2">
                            @if($editingQuestionId)
                                <button type="button" wire:click="cancelEditQuestion"
                                    class="rounded-xl border border-gray-300 bg-white px-5 py-3 text-sm font-bold text-gray-700 hover:bg-gray-50 transition">
                                    {{ __('Cancelar') }}
                                </button>
                            @endif
                            <button type="submit"
                                class="flex-1 rounded-xl {{ $editingQuestionId ? 'bg-amber-600 hover:bg-amber-500' : 'bg-indigo-600 hover:bg-indigo-500' }} py-3 text-sm font-extrabold text-white shadow-md transition">
                                @if($editingQuestionId)
                                    💾 {{ __('Actualizar Pregunta') }} ({{ $activeTypeMeta['label'] }}) — {{ $activePartObj['title'] ?? ('Parte ' . $selectedPartNumber) }}
                                @else
                                    ➕ {{ __('Guardar Pregunta') }} ({{ $activeTypeMeta['label'] }}) — {{ $activePartObj['title'] ?? ('Parte ' . $selectedPartNumber) }}
                                @endif
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Panel Derecho (5 cols): Preguntas Agrupadas por Partes --}}
            <div class="lg:col-span-5 space-y-4">
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">
                            Estructura del Examen
                        </h3>
                        <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-extrabold text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300">
                            Total: {{ $loadedTotal }} / {{ $plannedTotal }} preg. ({{ $currentQuiz?->questions?->sum('pivot.max_mark') ?? 0 }} pts)
                        </span>
                    </div>

                    <div class="space-y-5 max-h-[820px] overflow-y-auto pr-1">
                        @foreach($partsConfig as $part)
                            @php
                                $pNum = (int) $part['number'];
                                $partQuestions = $currentQuiz?->questions?->filter(fn($q) => (int) ($q->pivot->part_number ?? 1) === $pNum) ?? collect();
                            @endphp
                            <div class="rounded-xl border border-indigo-100 bg-indigo-50/20 p-3.5 dark:border-gray-700 dark:bg-gray-900/30">
                                <div class="flex items-center justify-between border-b border-indigo-100 pb-2 mb-3 dark:border-gray-700">
                                    <div>
                                        <span class="text-xs font-extrabold uppercase text-indigo-700 dark:text-indigo-300">
                                            {{ $part['title'] }}
                                        </span>
                                        @if(!empty($part['description']))
                                            <span class="text-xs text-gray-500"> — {{ $part['description'] }}</span>
                                        @endif
                                    </div>
                                    <span class="rounded bg-white px-2 py-0.5 text-[11px] font-bold text-gray-700 border border-gray-200 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $partQuestions->count() }} de {{ $part['target_questions'] }} preg.
                                    </span>
                                </div>

                                <div class="space-y-3">
                                    @forelse($partQuestions as $q)
                                        <div class="rounded-xl border {{ $editingQuestionId === $q->id ? 'border-indigo-500 ring-2 ring-indigo-200 bg-indigo-50/30' : 'border-gray-200 bg-white' }} p-3.5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-[10px] font-extrabold text-indigo-700">
                                                        {{ $q->type_icon }} {{ $q->type_label }}
                                                    </span>
                                                    <span class="rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                                                        {{ $q->pivot->max_mark }} pt(s)
                                                    </span>
                                                    @if(!empty($q->video_url))
                                                        <span class="rounded bg-purple-100 px-2 py-0.5 text-[10px] font-bold text-purple-800">
                                                            🎬 {{ $q->require_video_watch ? 'Video 🔒' : 'Video' }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <button type="button" wire:click="editQuestion({{ $q->id }})"
                                                        class="rounded bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700 hover:bg-indigo-100">
                                                        ✏️ {{ __('Editar') }}
                                                    </button>
                                                    <button type="button" wire:click="removeQuestion({{ $q->id }})"
                                                        data-confirm="{{ __('¿Quitar esta pregunta del examen?') }}"
                                                        class="rounded bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-600 hover:bg-red-100">
                                                        {{ __('Quitar') }}
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="mt-2 text-xs text-gray-900 dark:text-white rich-content">
                                                {!! $q->question_text !!}
                                            </div>

                                            @if(!empty($q->general_feedback))
                                                <div class="mt-2 rounded-lg bg-amber-50 p-2 text-[11px] text-amber-900 border border-amber-200 dark:bg-amber-950/30 dark:text-amber-300 rich-content">
                                                    <strong>💡 Retroalimentación:</strong>
                                                    <div>{!! $q->general_feedback !!}</div>
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="text-center text-xs text-gray-400 py-2">
                                            Sin preguntas aún en {{ $part['title'] }}.
                                        </p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($loadedTotal > 0)
                        <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                            <a href="{{ route('quiz.show', $currentQuiz->id) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-500">
                                👁️ Probar Examen con Temporizador
                            </a>
                            <button wire:click="goBack"
                                class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow hover:bg-emerald-500">
                                ✅ Finalizar
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

</div>
