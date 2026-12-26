<div class="space-y-6">
    @if (session()->has('status'))
        <div class="rounded-xl bg-emerald-50 p-4 text-sm font-bold text-emerald-800 border border-emerald-200">
            {{ session('status') }}
        </div>
    @endif
    @if (session()->has('error'))
        <div class="rounded-xl bg-red-50 p-4 text-sm font-bold text-red-800 border border-red-200">
            {{ session('error') }}
        </div>
    @endif

    <!-- Cabecera de la Tarea -->
    <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-blue-100 text-blue-800 px-3 py-0.5 text-xs font-extrabold">
                        📤 {{ __('Tarea') }}
                    </span>
                    @if($course)
                        <a href="{{ route('course.show', $course->id) }}" class="text-xs font-bold text-indigo-600 hover:underline">
                            ← {{ $course->fullname }}
                        </a>
                    @endif
                </div>
                <h1 class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white">
                    {{ $activity?->title ?? 'Tarea' }}
                </h1>
                <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-gray-500">
                    @if($assignment->due_date)
                        <span class="rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1 font-bold text-amber-800">
                            ⏰ {{ __('Fecha Límite:') }} {{ $assignment->due_date->format('d/m/Y h:i A') }}
                        </span>
                    @endif
                    <span class="rounded-lg bg-indigo-50 border border-indigo-200 px-2.5 py-1 font-bold text-indigo-800">
                        🎯 {{ __('Nota Máxima:') }} {{ $assignment->max_grade }} pts
                    </span>
                </div>
            </div>

            @if($canManage)
                <button type="button" wire:click="toggleEditPrompt"
                    class="px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 text-xs font-extrabold shrink-0">
                    {{ $isEditingPrompt ? '✕ Cerrar Edición' : '✏️ Editar Consigna y Configuración' }}
                </button>
            @endif
        </div>

        @if($isEditingPrompt && $canManage)
            <form wire:submit.prevent="savePrompt" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Título de la Tarea *</label>
                        <input type="text" wire:model="editTitle" class="w-full rounded-xl border-gray-300 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Calificación Máxima *</label>
                        <input type="number" step="0.01" wire:model="editMaxGrade" class="w-full rounded-xl border-gray-300 text-sm" required>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Fecha Límite</label>
                        <input type="datetime-local" wire:model="editDueDate" class="w-full rounded-xl border-gray-300 text-sm">
                    </div>
                    <label class="inline-flex items-center gap-2 pt-4 text-xs font-bold text-gray-700 cursor-pointer">
                        <input type="checkbox" wire:model="editAllowOnlineText" class="rounded text-indigo-600">
                        Permitir texto en línea
                    </label>
                    <label class="inline-flex items-center gap-2 pt-4 text-xs font-bold text-gray-700 cursor-pointer">
                        <input type="checkbox" wire:model="editAllowFileUpload" class="rounded text-indigo-600">
                        Permitir subir archivos
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Instrucciones / Contenido de la Tarea</label>
                    <textarea wire:model="editDescription" rows="4" class="w-full rounded-xl border-gray-300 text-sm"
                        placeholder="Describe detalladamente qué debe entregar el estudiante..."></textarea>
                </div>

                <!-- Campo Directo de Video para la Tarea -->
                <div class="p-4 rounded-xl bg-indigo-50/60 border border-indigo-200 space-y-3">
                    <label class="block text-xs font-extrabold text-indigo-900">
                        🎬 Video de Apoyo (Opcional: YouTube, Vimeo o subir MP4/WebM)
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-600 mb-1">Enlace de YouTube / Vimeo:</label>
                            <input type="text" wire:model="editVideoUrl" placeholder="https://www.youtube.com/watch?v=..."
                                class="w-full rounded-xl border-gray-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-600 mb-1">O subir archivo de video (MP4/WebM máx 50MB):</label>
                            <input type="file" wire:model="editVideoUpload" accept="video/mp4,video/webm,video/ogg"
                                class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                            <div wire:loading wire:target="editVideoUpload" class="text-[11px] font-bold text-indigo-700 mt-1">
                                ⏳ Subiendo video...
                            </div>
                            @error('editVideoUpload') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow">
                        💾 Guardar Cambios de la Tarea
                    </button>
                </div>
            </form>
        @else
            @php
                $assignVideo = \App\Support\HtmlMediaOptimizer::resolveVideoEmbed($assignment->video_url);
            @endphp
            @if($assignVideo)
                <div class="rounded-2xl overflow-hidden border border-indigo-200 bg-slate-950 shadow-md aspect-video max-w-3xl mx-auto">
                    @if($assignVideo['kind'] === 'iframe')
                        <iframe src="{{ $assignVideo['src'] }}" class="w-full h-full" frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen></iframe>
                    @else
                        <video src="{{ $assignVideo['src'] }}" controls playsinline class="w-full h-full object-contain"></video>
                    @endif
                </div>
            @endif
            @if($activity?->description)
                <div class="rounded-xl bg-slate-50 dark:bg-gray-900/40 border border-slate-200 dark:border-gray-700 p-4 text-sm text-gray-700 dark:text-gray-200 rich-content">
                    {!! $activity->description !!}
                </div>
            @endif
        @endif
    </div>

    <!-- Vista del Estudiante: Estado y Formulario de Entrega -->
    @if(!$canManage)
        <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700 space-y-5">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-700">
                <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">📋 Mi Entrega de Tarea</h2>
                @if($mySubmission)
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $mySubmission->status === 'graded' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800' }}">
                        {{ $mySubmission->status === 'graded' ? '✅ Calificada' : '📤 Enviada (' . $mySubmission->submitted_at?->format('d/m/Y H:i') . ')' }}
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800">
                        ⏳ Pendiente de entrega
                    </span>
                @endif
            </div>

            @if($mySubmission && $mySubmission->status === 'graded')
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 space-y-2">
                    <div class="text-sm font-extrabold text-emerald-900">
                        🏆 Calificación Obtenida: {{ $mySubmission->grade }} / {{ $assignment->max_grade }} pts
                    </div>
                    @if($mySubmission->feedback)
                        <div class="text-xs text-emerald-800">
                            <strong>💬 Retroalimentación del docente:</strong> {{ $mySubmission->feedback }}
                        </div>
                    @endif
                </div>
            @endif

            <form wire:submit.prevent="submitAssignment" class="space-y-4">
                @if($assignment->allow_online_text)
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                            ✍️ Respuesta / Texto en Línea
                        </label>
                        <textarea wire:model="onlineText" rows="5"
                            placeholder="Escribe aquí el desarrollo de tu tarea..."
                            class="w-full rounded-xl border-gray-300 text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                        @error('onlineText') <span class="text-xs text-red-600 block mt-1">{{ $message }}</span> @enderror
                    </div>
                @endif

                @if($assignment->allow_file_upload)
                    <div class="p-4 rounded-xl border-2 border-dashed border-indigo-200 bg-indigo-50/40 dark:bg-gray-900/30 dark:border-indigo-800 space-y-2">
                        <label class="block text-xs font-extrabold text-indigo-900 dark:text-indigo-200">
                            📎 Adjuntar Archivos (PDF, Word, Excel, PowerPoint, Imágenes, ZIP — máx 20 MB)
                        </label>
                        <input type="file" wire:model="uploadedFiles" multiple
                            class="block w-full text-xs text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                        <div wire:loading wire:target="uploadedFiles" class="text-xs font-bold text-indigo-600">
                            ⏳ Subiendo archivo(s)...
                        </div>
                        @error('uploadedFiles.*') <span class="text-xs text-red-600 block">{{ $message }}</span> @enderror

                        @if(!empty($existingAttachments))
                            <div class="pt-2 space-y-1.5">
                                <span class="text-[11px] font-bold text-gray-600 block">Archivos entregados:</span>
                                @foreach($existingAttachments as $attIdx => $att)
                                    <div class="flex items-center justify-between bg-white px-3 py-1.5 rounded-lg border text-xs">
                                        <a href="{{ $att['url'] ?? '#' }}" target="_blank" class="font-bold text-indigo-700 hover:underline truncate">
                                            📄 {{ $att['name'] ?? 'Archivo' }}
                                        </a>
                                        <button type="button" wire:click="removeAttachment({{ $attIdx }})" class="text-red-600 font-bold text-xs ml-2">✕</button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex justify-end">
                    <button type="submit" wire:loading.attr="disabled"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow">
                        📤 {{ $mySubmission ? 'Actualizar Entrega' : 'Enviar Tarea' }}
                    </button>
                </div>
            </form>
        </div>
    @else
        <!-- Vista del Docente/Admin: Entregas Recibidas y Calificación -->
        <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700 space-y-4">
            <h2 class="text-lg font-extrabold text-gray-900 dark:text-white">
                📥 Entregas de Estudiantes ({{ $allSubmissions->count() }})
            </h2>

            @if($allSubmissions->isEmpty())
                <p class="text-xs text-gray-500 py-6 text-center">Aún ningún estudiante ha enviado esta tarea.</p>
            @else
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach($allSubmissions as $sub)
                        <div class="py-4 space-y-2">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="font-bold text-sm text-gray-900 dark:text-white">{{ $sub->user?->name }}</span>
                                    <span class="text-xs text-gray-400 ml-2">{{ $sub->submitted_at?->format('d/m/Y H:i') }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($sub->status === 'graded')
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold">
                                            ✅ {{ $sub->grade }} / {{ $assignment->max_grade }} pts
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">
                                            ⏳ Sin calificar
                                        </span>
                                    @endif
                                    <button type="button" wire:click="openGrading({{ $sub->id }})"
                                        class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                                        ✏️ Calificar
                                    </button>
                                </div>
                            </div>

                            @if($sub->online_text)
                                <div class="rounded-xl bg-gray-50 p-3 text-xs text-gray-700 rich-content border">
                                    {!! $sub->online_text !!}
                                </div>
                            @endif

                            @if(!empty($sub->attachments))
                                <div class="flex flex-wrap gap-2">
                                    @foreach($sub->attachments as $att)
                                        <a href="{{ $att['url'] ?? '#' }}" target="_blank"
                                            class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-xs font-bold text-indigo-800 hover:bg-indigo-100">
                                            📎 {{ $att['name'] ?? 'Archivo' }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                            @if($gradingSubmissionId === $sub->id)
                                <form wire:submit.prevent="saveGrade" class="mt-2 p-4 rounded-xl bg-indigo-50/70 border border-indigo-200 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">Nota (0 - {{ $assignment->max_grade }}) *</label>
                                        <input type="number" step="0.01" wire:model="gradeScore" class="w-full rounded-xl border-gray-300 text-sm font-bold" required>
                                        @error('gradeScore') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-bold text-gray-700 mb-1">Retroalimentación</label>
                                        <input type="text" wire:model="gradeFeedback" placeholder="Comentarios para el estudiante..." class="w-full rounded-xl border-gray-300 text-sm">
                                    </div>
                                    <div class="flex gap-2">
                                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
                                            💾 Guardar Nota
                                        </button>
                                        <button type="button" wire:click="$set('gradingSubmissionId', null)" class="px-3 py-2 rounded-xl border text-xs font-bold">
                                            ✕
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
