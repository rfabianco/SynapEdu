<div class="space-y-6">
    @php
        $courseInst = $course->institution ?? auth()->user()?->institution;
    @endphp
    @if($courseInst)
        @php
            $cRawBg     = $courseInst->banner_bg_color ?: '#312e81';
            $cRawAccent = $courseInst->banner_accent_color ?: '#7c3aed';
            $cRawText   = $courseInst->banner_text_color ?: '#ffffff';
            $cBgColor     = preg_match('/^#[0-9A-Fa-f]{6}$/', $cRawBg) ? $cRawBg : '#312e81';
            $cAccentColor = preg_match('/^#[0-9A-Fa-f]{6}$/', $cRawAccent) ? $cRawAccent : '#7c3aed';
            $cTextColor   = preg_match('/^#[0-9A-Fa-f]{6}$/', $cRawText) ? $cRawText : '#ffffff';
            $cStyle       = $courseInst->banner_style ?: 'gradient_custom';
            $cBannerCss = match($cStyle) {
                'solid_custom'    => "background-color: {$cBgColor}; color: {$cTextColor}; border: 3px solid {$cAccentColor};",
                'glass_modern'    => "background: linear-gradient(135deg, {$cBgColor}ee 0%, {$cAccentColor}cc 100%); color: {$cTextColor}; border: 2px solid rgba(255,255,255,0.35);",
                'minimal_outline' => "background-color: {$cBgColor}; color: {$cTextColor}; border-left: 10px solid {$cAccentColor};",
                'dark_executive'  => "background: linear-gradient(135deg, #0f172a 0%, {$cBgColor} 60%, {$cAccentColor} 100%); color: {$cTextColor};",
                default           => "background: linear-gradient(135deg, {$cBgColor} 0%, {$cAccentColor} 100%); color: {$cTextColor};",
            };
            $cGallery = [];
            if ($courseInst->banner_media_type !== 'none') {
                if (!empty($courseInst->banner_items) && is_array($courseInst->banner_items)) {
                    $cGallery = $courseInst->banner_items;
                } elseif (!empty($courseInst->banner_media_path)) {
                    $cGallery = [['type' => $courseInst->banner_media_type ?: 'image', 'url' => $courseInst->banner_media_path]];
                }
            }
            $cWidth = preg_match('/^(auto|\d{1,4}(px|%|vw))$/i', trim((string) ($courseInst->banner_media_width ?: '100%'))) ? trim((string) ($courseInst->banner_media_width ?: '100%')) : '100%';
            $cHeight = preg_match('/^(auto|\d{1,4}(px|%|vh))$/i', trim((string) ($courseInst->banner_media_height ?: '220px'))) ? trim((string) ($courseInst->banner_media_height ?: '220px')) : '220px';
            $cAutoH = (strtolower($cHeight) === 'auto');
        @endphp
        <!-- Banner Institucional en el Curso -->
        <div class="relative overflow-hidden rounded-2xl shadow-lg p-5 sm:p-6 space-y-4" style="{{ $cBannerCss }}">
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    @if($courseInst->show_logo_in_banner && $courseInst->logo_path)
                        <div class="bg-white keep-light p-2 rounded-2xl shadow shrink-0">
                            <img src="{{ $courseInst->logo_path }}" alt="Logo {{ $courseInst->name }}"
                                class="h-12 sm:h-14 w-auto max-w-[160px] object-contain rounded-xl" decoding="sync">
                        </div>
                    @endif
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-0.5 text-xs font-bold backdrop-blur-md">
                            🏫 {{ $courseInst->name }} ({{ $courseInst->code }})
                        </span>
                        @if(filled($courseInst->banner_title))
                            <h2 class="mt-1.5 text-xl sm:text-2xl font-extrabold tracking-tight" style="color: {{ $cTextColor }};">
                                {{ $courseInst->banner_title }}
                            </h2>
                        @endif
                        @if(filled($courseInst->banner_subtitle))
                            <p class="mt-1 text-xs sm:text-sm opacity-90 max-w-3xl" style="color: {{ $cTextColor }};">
                                {{ $courseInst->banner_subtitle }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
            @if(count($cGallery) > 0)
                @php $cFirst = $cGallery[0]; @endphp
                <div class="relative z-10 flex justify-center">
                    <div class="rounded-2xl overflow-hidden shadow-xl bg-black/20 flex items-center justify-center"
                         style="width: fit-content; max-width: min(100%, {{ $cWidth }}); height: auto; border: 2px solid rgba(255,255,255,0.25);">
                        @if(($cFirst['type'] ?? 'image') === 'video')
                            <video src="{{ $cFirst['url'] ?? '' }}" controls autoplay muted loop playsinline
                                class="max-w-full object-contain block" style="{{ $cAutoH ? '' : 'max-height:' . $cHeight . ';' }}"></video>
                        @else
                            <img src="{{ $cFirst['url'] ?? '' }}" alt="Banner {{ $courseInst->name }}" decoding="sync"
                                class="w-auto h-auto max-w-full object-contain block" style="{{ $cAutoH ? '' : 'max-height:' . $cHeight . ';' }}">
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- Banner de Cabecera del Curso -->
    <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start gap-4">
                @if($course->cover_image)
                    <img src="{{ $course->cover_image }}" alt="{{ $course->fullname }}"
                        class="h-16 w-16 sm:h-20 sm:w-20 rounded-2xl object-cover border border-gray-200 dark:border-gray-700 shrink-0 shadow-md" decoding="sync">
                @endif
                <div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300">
                            {{ $course->category->name ?? 'General' }}
                        </span>
                        <span class="text-xs text-gray-400 font-mono">{{ $course->shortname }}</span>
                        @if($course->is_published)
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Visible</span>
                        @endif
                    </div>

                    <h1 class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white sm:text-3xl">
                        {{ $course->fullname }}
                    </h1>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300 max-w-3xl">
                        {{ $course->summary }}
                    </p>
                </div>
            </div>

            <!-- Botones de Acción y Modo Edición Moodle -->
            <div class="flex flex-col items-start md:items-end gap-3">
                @if($canEdit)
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            wire:click="toggleCourseVisibility"
                            class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold shadow-sm border transition
                            {{ $course->is_published
                                ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100'
                                : 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100' }}">
                            <span>{{ $course->is_published ? '👁️ Visible para Estudiantes' : '🙈 Oculto para Estudiantes' }}</span>
                        </button>
                        <button 
                            wire:click="toggleEditing" 
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold shadow-sm transition
                            {{ $isEditing ? 'bg-amber-500 text-white hover:bg-amber-600' : 'bg-gray-900 text-white hover:bg-gray-800 dark:bg-gray-100 dark:text-gray-900' }}">
                            <span>{{ $isEditing ? '🔒 Desactivar Edición' : '✏️ Activar Edición' }}</span>
                        </button>
                    </div>
                @endif

                <!-- Barra de Progreso del Alumno -->
                <div class="w-full md:w-56 rounded-xl bg-gray-50 p-3 border border-gray-100 dark:bg-gray-900/50 dark:border-gray-700">
                    <div class="flex items-center justify-between text-xs font-semibold">
                        <span class="text-gray-700 dark:text-gray-300">Progreso</span>
                        <span class="text-indigo-600 dark:text-indigo-400">{{ $progressPercentage }}%</span>
                    </div>
                    <div class="mt-1.5 h-2 w-full rounded-full bg-gray-200 dark:bg-gray-700">
                        <div class="h-2 rounded-full bg-indigo-600 transition-all duration-300" style="width: {{ $progressPercentage }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pestañas de Navegación del Curso al estilo Moodle -->
        <div class="mt-6 flex border-b border-gray-200 dark:border-gray-700 space-x-6 text-sm font-semibold">
            <button 
                wire:click="setTab('course')"
                class="pb-3 border-b-2 transition {{ $activeTab === 'course' ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400 dark:border-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400' }}">
                📖 Curso
            </button>
            <button 
                wire:click="setTab('participants')"
                class="pb-3 border-b-2 transition {{ $activeTab === 'participants' ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400 dark:border-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400' }}">
                👥 Participantes ({{ $course->enrollments->count() }})
            </button>
            <button 
                wire:click="setTab('grades')"
                class="pb-3 border-b-2 transition {{ $activeTab === 'grades' ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400 dark:border-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400' }}">
                📊 Calificaciones
            </button>
        </div>
    </div>

    @if (session()->has('error'))
        <div class="rounded-xl bg-red-50 p-4 text-sm font-extrabold text-red-800 border-2 border-red-300 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    @if (session()->has('status'))
        <div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <!-- ========================================== -->
    <!-- PESTAÑA 1: CONTENIDO DEL CURSO (TEMAS)    -->
    <!-- ========================================== -->
    @if($activeTab === 'course')
        <div class="space-y-6">
            @if($isEditing)
                <div class="flex justify-end">
                    <button 
                        wire:click="openAddSectionModal"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white shadow hover:bg-indigo-500">
                        <span>➕</span> Añadir una Sección / Tema
                    </button>
                </div>
            @endif

            @foreach($course->sections as $section)
                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/75 px-6 py-4 dark:border-gray-700/60 dark:bg-gray-800/80">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-xs font-semibold text-white">
                                    {{ $loop->iteration }}
                                </span>
                                {{ $section->title }}
                            </h3>
                            @if($section->summary)
                                <p class="mt-1 text-xs text-gray-500 pl-8">{{ $section->summary }}</p>
                            @endif
                        </div>

                        @if($isEditing)
                            <div class="flex items-center gap-2">
                                <button 
                                    wire:click="deleteSection({{ $section->id }})" 
                                    data-confirm="¿Eliminar esta sección y todas sus actividades?"
                                    class="text-xs text-red-600 hover:text-red-800 font-semibold">
                                    Eliminar Tema
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 space-y-5">
                        @php
                            $quizActivities = $section->activities->filter(fn($a) => $a->type === 'quiz');
                            $otherActivities = $section->activities->filter(fn($a) => $a->type !== 'quiz');
                        @endphp

                        @if($quizActivities->isNotEmpty())
                            <!-- EXÁMENES EN FORMATO TARJETA (Como las Tarjetas de Curso) -->
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach($quizActivities as $activity)
                                    @php
                                        $isDone = !empty($completions[$activity->id]);
                                        $quizModel = $activity->actable;
                                        $quizPaidBlocked = !$canEdit && $quizModel && !$quizModel->hasStudentPaid(auth()->id());
                                        $quizAttemptBlocked = $activity->actable_id && !$canEdit && \App\Models\QuizAttempt::where('quiz_id', $activity->actable_id)
                                            ->where('user_id', auth()->id())
                                            ->where('status', 'blocked_anticheat')
                                            ->exists();
                                    @endphp
                                    <div class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition hover:shadow-lg dark:border-gray-700 dark:bg-gray-800">
                                        <div>
                                            <!-- Cabecera Visual de la Tarjeta del Examen -->
                                            <div class="relative h-32 w-full bg-gradient-to-br from-[#0b2545] via-[#123c73] to-[#0284c7] p-4 flex flex-col justify-between text-white overflow-hidden">
                                                <div class="pointer-events-none absolute -right-6 -bottom-6 h-24 w-24 rounded-full bg-white/10 blur-xl"></div>
                                                <div class="flex items-center justify-between gap-2 relative z-10">
                                                    <span class="rounded-full bg-white/20 backdrop-blur-sm px-2.5 py-0.5 text-[11px] font-extrabold uppercase tracking-wider">
                                                        📝 {{ __('Cuestionario') }}
                                                    </span>
                                                    <div class="flex items-center gap-1.5">
                                                        @if($isEditing)
                                                            <button wire:click="deleteActivity({{ $activity->id }})"
                                                                data-confirm="¿Eliminar esta actividad?"
                                                                class="h-7 w-7 rounded-lg bg-rose-500/90 hover:bg-rose-600 text-white text-xs flex items-center justify-center shadow"
                                                                title="Eliminar">
                                                                🗑️
                                                            </button>
                                                        @endif
                                                        <button wire:click="toggleActivityCompletion({{ $activity->id }})"
                                                            title="Marcar como realizada"
                                                            class="flex h-7 w-7 items-center justify-center rounded-lg border transition shadow-sm
                                                            {{ $isDone ? 'border-emerald-400 bg-emerald-500 text-white' : 'border-white/40 bg-white/15 text-transparent hover:bg-white/25' }}">
                                                            ✓
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="relative z-10 flex items-center justify-between gap-2">
                                                    <span class="text-xs font-bold text-sky-100">
                                                        ⏱️ {{ $quizModel?->time_limit_minutes ?? 30 }} min
                                                    </span>
                                                    <span class="rounded-full bg-white/95 px-2.5 py-0.5 text-[11px] font-extrabold text-[#0b2545]">
                                                        {{ $activity->max_score }} pts
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Cuerpo de la Tarjeta -->
                                            <div class="p-4 space-y-2.5">
                                                <h4 class="text-base font-extrabold text-gray-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">
                                                    @if($activity->actable_id)
                                                        <a href="{{ route('quiz.show', $activity->actable_id) }}">
                                                            {{ $activity->title }}
                                                        </a>
                                                    @else
                                                        {{ $activity->title }}
                                                    @endif
                                                </h4>

                                                @if($activity->description)
                                                    <div class="text-xs text-gray-600 dark:text-gray-300 rich-content line-clamp-2 overflow-hidden">
                                                        {!! $activity->description !!}
                                                    </div>
                                                @endif

                                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                                    @if($quizModel && $quizModel->is_paid && $quizModel->price > 0)
                                                        <span class="rounded-full bg-amber-100 border border-amber-300 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-900">
                                                            💲 Examen de Pago: ${{ number_format($quizModel->price, 0, ',', '.') }}
                                                        </span>
                                                        @if(!$canEdit)
                                                            @if($quizModel->hasStudentPaid(auth()->id()))
                                                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-800">
                                                                    ✅ Pago Habilitado
                                                                </span>
                                                            @else
                                                                <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-[10px] font-extrabold text-red-800">
                                                                    🔒 Requiere Pago Previo
                                                                </span>
                                                            @endif
                                                        @endif
                                                    @endif
                                                    @if($activity->due_date)
                                                        <span class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold">
                                                            ⏰ Vence: {{ $activity->due_date->format('d/m/Y H:i') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Pie de Tarjeta con Botón de Acción -->
                                        <div class="border-t border-gray-100 bg-gray-50/70 p-3.5 dark:border-gray-700/60 dark:bg-gray-800/60">
                                            @if($activity->actable_id)
                                                @if($quizAttemptBlocked)
                                                    <a href="{{ route('quiz.show', $activity->actable_id) }}" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-rose-700 shadow-sm transition">
                                                        🚫 Examen Bloqueado
                                                    </a>
                                                @elseif($quizPaidBlocked)
                                                    <a href="{{ route('quiz.show', $activity->actable_id) }}" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-600 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-amber-500 shadow-sm transition">
                                                        🔒 Habilitar / Pagar Examen →
                                                    </a>
                                                @else
                                                    <a href="{{ route('quiz.show', $activity->actable_id) }}" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-indigo-500 shadow-sm transition">
                                                        📝 Iniciar Examen →
                                                    </a>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($otherActivities->isNotEmpty())
                            <div class="divide-y divide-gray-100 dark:divide-gray-700/60">
                                @foreach($otherActivities as $activity)
                                    @php
                                        $isDone = !empty($completions[$activity->id]);
                                    @endphp
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl hover:bg-gray-50/80 dark:hover:bg-gray-700/40 transition">
                                        <div class="flex items-start gap-3.5 min-w-0 flex-1">
                                            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl 
                                                @if($activity->type === 'assignment') bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300
                                                @elseif($activity->type === 'forum') bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300
                                                @else bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300
                                                @endif">
                                                @if($activity->type === 'assignment') 📤
                                                @elseif($activity->type === 'forum') 💬
                                                @else 📄
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $activity->title }}</span>
                                                    <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                                        {{ $activity->type }}
                                                    </span>
                                                </div>
                                                @if($activity->description)
                                                    <div class="mt-2 text-xs text-gray-600 dark:text-gray-300 rich-content overflow-hidden max-w-2xl">
                                                        {!! $activity->description !!}
                                                    </div>
                                                @endif
                                                <div class="mt-2 flex flex-wrap items-center gap-3 text-[11px] text-gray-400">
                                                    @if($activity->due_date)
                                                        <span class="text-amber-600 dark:text-amber-400 font-medium">⏰ Vence: {{ $activity->due_date->format('d/m/Y H:i') }}</span>
                                                    @endif
                                                    <span>Puntaje: {{ $activity->max_score }} pts</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0 self-end sm:self-center">
                                            @if($activity->type === 'assignment' && $activity->actable_id)
                                                <a href="{{ route('assignment.show', $activity->actable_id) }}"
                                                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-blue-500 shadow-sm transition">
                                                    📤 {{ $canEdit ? __('Gestionar Tarea') : __('Abrir / Entregar Tarea') }} →
                                                </a>
                                            @elseif($activity->type === 'forum' && $activity->actable_id)
                                                <a href="{{ route('forum.show', $activity->actable_id) }}"
                                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-emerald-500 shadow-sm transition">
                                                    💬 {{ __('Entrar al Foro') }} →
                                                </a>
                                            @endif
                                            @if($isEditing)
                                                <button wire:click="deleteActivity({{ $activity->id }})" data-confirm="¿Eliminar esta actividad?" class="p-1 text-xs text-red-500 hover:text-red-700">🗑️</button>
                                            @endif
                                            <button wire:click="toggleActivityCompletion({{ $activity->id }})" title="Marcar como realizada"
                                                class="flex h-7 w-7 items-center justify-center rounded-lg border transition {{ $isDone ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-gray-300 text-transparent hover:border-gray-400 dark:border-gray-600' }}">
                                                ✓
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($section->activities->isEmpty())
                            <div class="p-6 text-center text-xs text-gray-400">
                                No hay actividades en esta sección aún.
                            </div>
                        @endif

                        <!-- Botón Añadir Actividad al estilo Moodle en Modo Edición -->
                        @if($isEditing)
                            <div class="p-3 text-center bg-gray-50/50 rounded-xl mt-2 dark:bg-gray-800/40 border border-dashed border-gray-300 dark:border-gray-700">
                                <button 
                                    wire:click="openAddActivityModal({{ $section->id }})"
                                    class="inline-flex items-center gap-2 text-xs font-bold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">
                                    <span>➕</span> Añadir una actividad o recurso
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- ========================================== -->
    <!-- PESTAÑA 2: PARTICIPANTES & MATRÍCULAS     -->
    <!-- ========================================== -->
    @if($activeTab === 'participants')
        <div class="space-y-6">
            <div class="flex items-center justify-between rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                <div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Usuarios Matriculados</h3>
                    <p class="text-xs text-gray-500">Gestiona quiénes tienen acceso al aula como estudiantes o docentes.</p>
                </div>

                @if($canEdit)
                    <button 
                        wire:click="openEnrollModal"
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white shadow hover:bg-indigo-500">
                        <span>➕</span> Matricular Usuarios
                    </button>
                @endif
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                    <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:border-gray-700 dark:bg-gray-700/50 dark:text-gray-300">
                        <tr>
                            <th class="px-6 py-4">Nombre Completo</th>
                            <th class="px-6 py-4">Correo</th>
                            <th class="px-6 py-4">Rol en el Curso</th>
                            <th class="px-6 py-4">Fecha de Inscripción</th>
                            @if($canEdit) <th class="px-6 py-4 text-right">Acción</th> @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($paginatedEnrollments as $enr)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30">
                                <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                    <div class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold">
                                        {{ strtoupper(substr($enr->user->name, 0, 1)) }}
                                    </div>
                                    {{ $enr->user->name }}
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-gray-500">
                                    {{ $enr->user->email }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="rounded-md px-2 py-0.5 text-xs font-semibold
                                        @if($enr->role === 'teacher') bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300
                                        @else bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300
                                        @endif">
                                        {{ $enr->role === 'teacher' ? 'Docente / Profesor' : 'Estudiante' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-400">
                                    {{ $enr->enrolled_at ? $enr->enrolled_at->format('d/m/Y') : '-' }}
                                </td>
                                @if($canEdit)
                                    <td class="px-6 py-4 text-right">
                                        <button 
                                            wire:click="unenrollUser({{ $enr->id }})"
                                            data-confirm="¿Desmatricular a este usuario del curso?"
                                            class="text-xs font-semibold text-red-600 hover:text-red-800">
                                            Dar de baja
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($paginatedEnrollments->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                        {{ $paginatedEnrollments->links() }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- PESTAÑA 3: CALIFICACIONES (GRADEBOOK)     -->
    <!-- ========================================== -->
    @if($activeTab === 'grades')
        <div class="space-y-6">
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Libro de Calificaciones (Gradebook)</h3>
                <p class="text-xs text-gray-500">Matriz completa de notas de actividades y cálculo del promedio general por alumno.</p>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:border-gray-700 dark:bg-gray-700/50 dark:text-gray-300">
                            <tr>
                                <th class="px-6 py-4">Estudiante</th>
                                @foreach($evaluatableActivities as $act)
                                    <th class="px-4 py-4 text-center">
                                        {{ $act->title }}
                                        <div class="text-[10px] text-gray-400 font-normal">Máx: {{ $act->max_score }}</div>
                                    </th>
                                @endforeach
                                <th class="px-6 py-4 text-right">Total Acumulado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($gradesMatrix as $row)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30">
                                    <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">
                                        {{ $row['user']->name }}
                                        <div class="text-[11px] text-gray-400 font-mono">{{ $row['user']->email }}</div>
                                    </td>
                                    @foreach($evaluatableActivities as $act)
                                        @php
                                            $grade = $row['scores'][$act->id] ?? null;
                                        @endphp
                                        <td class="px-4 py-4 text-center font-mono">
                                            @if($grade !== null)
                                                <span class="font-bold text-gray-900 dark:text-white">{{ $grade }}</span>
                                            @else
                                                <span class="text-xs text-gray-400">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-6 py-4 text-right">
                                        <span class="text-base font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ $row['totalEarned'] }}
                                        </span>
                                        <span class="text-xs text-gray-400">/ {{ $row['maxPossible'] }} ({{ $row['percentage'] }}%)</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-6 py-8 text-center text-xs text-gray-400">
                                        No hay estudiantes matriculados o actividades evaluables en este curso todavía.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- MODAL: AÑADIR SECCIÓN / TEMA              -->
    <!-- ========================================== -->
    @if($showSectionModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800 dark:border dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Añadir Nueva Sección</h3>
                <form wire:submit.prevent="saveSection" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Título de la Sección *</label>
                        <input type="text" wire:model="newSectionTitle" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Resumen / Descripción</label>
                        <textarea wire:model="newSectionSummary" rows="2" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showSectionModal', false)" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold">Cancelar</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white">Guardar Sección</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- MODAL: AÑADIR ACTIVIDAD O RECURSO         -->
    <!-- ========================================== -->
    @if($showActivityModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800 dark:border dark:border-gray-700">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Añadir una actividad o recurso</h3>
                
                <form wire:submit.prevent="saveActivity" class="mt-4 space-y-4">
                    <!-- Selector de Tipo al estilo Moodle -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Tipo de Actividad</label>
                        <div class="mt-2 grid grid-cols-3 gap-3">
                            <label class="flex flex-col items-center justify-center rounded-xl border p-3 cursor-pointer transition {{ $activityType === 'quiz' ? 'border-indigo-600 bg-indigo-50/50 text-indigo-700' : 'border-gray-200' }}">
                                <input type="radio" wire:model.live="activityType" value="quiz" class="sr-only">
                                <span class="text-2xl">📝</span>
                                <span class="mt-1 text-xs font-bold">Cuestionario</span>
                            </label>
                            <label class="flex flex-col items-center justify-center rounded-xl border p-3 cursor-pointer transition {{ $activityType === 'assignment' ? 'border-indigo-600 bg-indigo-50/50 text-indigo-700' : 'border-gray-200' }}">
                                <input type="radio" wire:model.live="activityType" value="assignment" class="sr-only">
                                <span class="text-2xl">📤</span>
                                <span class="mt-1 text-xs font-bold">Tarea</span>
                            </label>
                            <label class="flex flex-col items-center justify-center rounded-xl border p-3 cursor-pointer transition {{ $activityType === 'forum' ? 'border-indigo-600 bg-indigo-50/50 text-indigo-700' : 'border-gray-200' }}">
                                <input type="radio" wire:model.live="activityType" value="forum" class="sr-only">
                                <span class="text-2xl">💬</span>
                                <span class="mt-1 text-xs font-bold">Foro</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Nombre de la Actividad *</label>
                        <input type="text" wire:model="activityTitle" placeholder="Ej: Examen Unidad 1" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" required>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Instrucciones / Descripción</label>
                        <textarea wire:model="activityDescription" rows="2" placeholder="Indicaciones para los alumnos..." class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                    </div>

                    @if($activityType === 'quiz')
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Tiempo (min)</label>
                                <input type="number" wire:model="quizTimeLimit" min="1" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Intentos</label>
                                <input type="number" wire:model="quizAttempts" min="1" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Nota Máx</label>
                                <input type="number" wire:model="maxScore" min="1" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            </div>
                        </div>
                    @endif

                    @if($activityType === 'assignment')
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Fecha Límite</label>
                                <input type="datetime-local" wire:model="assignmentDueDate" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Calificación Máx</label>
                                <input type="number" wire:model="maxScore" min="1" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" wire:click="$set('showActivityModal', false)" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold">Cancelar</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white">Guardar Actividad</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ========================================================== -->
    <!-- MODAL: MATRICULAR UNO O VARIOS ESTUDIANTES RÁPIDAMENTE    -->
    <!-- ========================================================== -->
    @if($showEnrollModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800 dark:border dark:border-gray-700">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="text-lg font-extrabold text-gray-900 dark:text-white">👥 Matricular Uno o Varios Estudiantes</h3>
                        <p class="text-xs text-gray-500">Marca uno, varios o todos los estudiantes para matricularlos en un solo paso.</p>
                    </div>
                    <button wire:click="$set('showEnrollModal', false)" class="text-gray-400 hover:text-gray-600 text-lg font-bold">✕</button>
                </div>

                <form wire:submit.prevent="enrollUser" class="mt-4 space-y-4">
                    <div class="flex flex-col sm:flex-row gap-2 justify-between items-center">
                        <input type="text" wire:model.live.debounce.250ms="enrollSearch"
                            placeholder="🔍 Buscar por nombre, usuario o documento..."
                            class="w-full sm:flex-1 rounded-xl border border-gray-300 px-3 py-2 text-xs">

                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" wire:click="selectAllNonEnrolled"
                                class="px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-extrabold border border-indigo-200">
                                ☑️ Seleccionar Todos ({{ $nonEnrolledUsers->count() }})
                            </button>
                            @if(count($selectedUserIds) > 0)
                                <button type="button" wire:click="clearSelectedNonEnrolled"
                                    class="px-2.5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold">
                                    Limpiar
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="max-h-72 overflow-y-auto rounded-xl border border-gray-200 divide-y divide-gray-100 bg-gray-50/40">
                        {{-- 1. Estudiantes / Usuarios disponibles para matricular --}}
                        @if($nonEnrolledUsers->isNotEmpty())
                            <div class="bg-indigo-50/80 px-4 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-indigo-800">
                                📌 Disponibles para Matricular ({{ $nonEnrolledUsers->count() }}) — Marca las casillas:
                            </div>
                            @foreach($nonEnrolledUsers as $neu)
                                <label wire:key="non-enrolled-{{ $neu->id }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-indigo-50/60 cursor-pointer transition bg-white">
                                    <div class="flex items-center gap-3">
                                        <input type="checkbox" wire:model.live="selectedUserIds" value="{{ $neu->id }}"
                                            class="h-4 w-4 rounded text-indigo-600 border-gray-300 focus:ring-indigo-500">
                                        <div>
                                            <div class="text-xs font-bold text-gray-900">{{ $neu->name }}</div>
                                            <div class="text-[11px] text-gray-500 font-mono">
                                                👤 {{ $neu->username ?? $neu->email }}
                                                @if($neu->document_id) • Doc: {{ $neu->document_id }} @endif
                                            </div>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-700">
                                        Disponible
                                    </span>
                                </label>
                            @endforeach
                        @else
                            <div class="p-4 text-center text-xs text-gray-500 bg-white">
                                Todos los estudiantes registrados en esta institución ya están matriculados en este curso.
                                <a href="{{ route('admin.users') }}" class="text-indigo-600 font-extrabold hover:underline block mt-1">
                                    ➕ Ir a Usuarios & Alumnos para registrar o cargar más estudiantes por CSV →
                                </a>
                            </div>
                        @endif

                        {{-- 2. Estudiantes que YA están matriculados en este curso --}}
                        @if($enrolledUsersForModal->isNotEmpty())
                            <div class="bg-emerald-50/90 px-4 py-1.5 text-[11px] font-extrabold uppercase tracking-wider text-emerald-800">
                                ✅ Ya Matriculados en este Curso ({{ $enrolledUsersForModal->count() }}):
                            </div>
                            @foreach($enrolledUsersForModal as $enrItem)
                                @if($enrItem->user)
                                    <div wire:key="already-enrolled-{{ $enrItem->id }}" class="flex items-center justify-between px-4 py-2.5 bg-emerald-50/20">
                                        <div class="flex items-center gap-3">
                                            <input type="checkbox" checked disabled
                                                class="h-4 w-4 rounded text-emerald-600 border-emerald-300 opacity-75">
                                            <div>
                                                <div class="text-xs font-bold text-gray-800">{{ $enrItem->user->name }}</div>
                                                <div class="text-[11px] text-gray-500 font-mono">
                                                    👤 {{ $enrItem->user->username ?? $enrItem->user->email }}
                                                    • Rol: {{ $enrItem->role === 'teacher' ? 'Docente' : 'Estudiante' }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-[10px] font-extrabold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">
                                                ✓ Matriculado
                                            </span>
                                            <button type="button" wire:click="unenrollUser({{ $enrItem->id }})"
                                                class="text-[10px] font-bold text-red-600 hover:underline">
                                                Quitar
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">Asignar Rol en el Curso</label>
                        <select wire:model="enrollRole" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <option value="student">🎓 Estudiante</option>
                            <option value="teacher">👨‍🏫 Profesor con permiso de edición</option>
                            <option value="non_editing_teacher">📋 Profesor Auxiliar sin permiso de edición</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-gray-100 dark:border-gray-700">
                        <span class="text-xs font-extrabold text-indigo-700">
                            Seleccionados: {{ count($selectedUserIds) }} usuario(s)
                        </span>
                        <div class="flex gap-2">
                            <button type="button" wire:click="$set('showEnrollModal', false)" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="rounded-xl bg-indigo-600 hover:bg-indigo-700 px-5 py-2 text-xs font-extrabold text-white shadow">
                                ✅ Matricular Seleccionados ({{ count($selectedUserIds) }})
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
