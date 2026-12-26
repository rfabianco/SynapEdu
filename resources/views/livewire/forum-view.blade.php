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

    <!-- Cabecera del Foro -->
    <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-emerald-100 text-emerald-800 px-3 py-0.5 text-xs font-extrabold">
                        💬 {{ __('Foro') }}
                    </span>
                    @if($course)
                        <a href="{{ route('course.show', $course->id) }}" class="text-xs font-bold text-indigo-600 hover:underline">
                            ← {{ $course->fullname }}
                        </a>
                    @endif
                </div>
                <h1 class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white">
                    {{ $activity?->title ?? $forum->name }}
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($canManage)
                    <button type="button" wire:click="toggleEditForum"
                        class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 text-xs font-extrabold">
                        {{ $isEditingForum ? '✕ Cerrar Edición' : '✏️ Editar Tema del Foro' }}
                    </button>
                @endif
                <button type="button" wire:click="$set('showNewTopicForm', true); selectDiscussion(null)"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow">
                    ➕ Nuevo Tema de Debate
                </button>
            </div>
        </div>

        @if($isEditingForum && $canManage)
            <form wire:submit.prevent="saveForumDetails" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Nombre del Foro *</label>
                        <input type="text" wire:model="editForumTitle" class="w-full rounded-xl border-gray-300 text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Tipo de Foro</label>
                        <select wire:model="editForumType" class="w-full rounded-xl border-gray-300 text-sm">
                            <option value="general">💬 Debate General</option>
                            <option value="q_and_a">❓ Preguntas y Respuestas</option>
                            <option value="news">📢 Novedades / Avisos</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Consigna / Descripción del Foro</label>
                    <textarea wire:model="editForumDescription" rows="3" class="w-full rounded-xl border-gray-300 text-sm"
                        placeholder="Explica la pregunta o tema sobre el cual deben debatir los estudiantes..."></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow">
                        💾 Guardar Cambios del Foro
                    </button>
                </div>
            </form>
        @else
            @if($activity?->description || $forum->description)
                <div class="rounded-xl bg-slate-50 dark:bg-gray-900/40 border border-slate-200 dark:border-gray-700 p-4 text-sm text-gray-700 dark:text-gray-200 rich-content">
                    {!! $activity?->description ?: $forum->description !!}
                </div>
            @endif
        @endif
    </div>

    <!-- Formulario Nuevo Tema de Debate -->
    @if($showNewTopicForm)
        <div class="rounded-2xl bg-white p-6 shadow-sm border-2 border-emerald-300 dark:bg-gray-800 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-gray-900 dark:text-white">✍️ Crear Nuevo Tema de Debate</h2>
                <button type="button" wire:click="$set('showNewTopicForm', false)" class="text-gray-400 hover:text-gray-600 font-bold text-lg">&times;</button>
            </div>
            <form wire:submit.prevent="createDiscussion" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Asunto / Título del Debate *</label>
                    <input type="text" wire:model="topicSubject" placeholder="Ej: Opinión sobre el tema de la unidad..."
                        class="w-full rounded-xl border-gray-300 text-sm dark:bg-gray-700 dark:text-white" required>
                    @error('topicSubject') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Mensaje *</label>
                    <textarea wire:model="topicMessage" rows="4" placeholder="Escribe tu aporte o pregunta para iniciar el debate..."
                        class="w-full rounded-xl border-gray-300 text-sm dark:bg-gray-700 dark:text-white" required></textarea>
                    @error('topicMessage') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showNewTopicForm', false)" class="px-4 py-2 rounded-xl border text-xs font-bold">Cancelar</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow">
                        📤 Publicar Tema en el Foro
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Vista de un Hilo Seleccionado -->
    @if($activeDiscussion)
        <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700 space-y-5">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-700">
                <div>
                    <button type="button" wire:click="selectDiscussion(null)" class="text-xs font-bold text-indigo-600 hover:underline mb-1">
                        ← Volver a todos los temas
                    </button>
                    <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">
                        {{ $activeDiscussion->is_pinned ? '📌 ' : '' }}{{ $activeDiscussion->is_locked ? '🔒 ' : '' }}{{ $activeDiscussion->name }}
                    </h2>
                </div>
            </div>

            <div class="space-y-4">
                @foreach($activeDiscussion->posts as $post)
                    <div class="rounded-xl border {{ $loop->first ? 'border-indigo-200 bg-indigo-50/40' : 'border-gray-200 bg-gray-50/50' }} p-4 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="h-7 w-7 rounded-full bg-indigo-600 text-white font-bold flex items-center justify-center text-[11px]">
                                    {{ strtoupper(substr($post->author?->name ?? 'U', 0, 2)) }}
                                </span>
                                <span class="font-extrabold text-gray-900">{{ $post->author?->name }}</span>
                            </div>
                            <span class="text-gray-400">{{ $post->created_at?->format('d/m/Y h:i A') }}</span>
                        </div>
                        <div class="text-sm text-gray-800 rich-content pl-9">
                            {!! nl2br(e(strip_tags($post->message))) === $post->message ? e($post->message) : $post->message !!}
                        </div>
                    </div>
                @endforeach
            </div>

            @if(!$activeDiscussion->is_locked || $canManage)
                <form wire:submit.prevent="postReply" class="pt-3 border-t border-gray-100 space-y-3">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">💬 Responder a este tema:</label>
                    <textarea wire:model="replyMessage" rows="3" placeholder="Escribe tu comentario o respuesta..."
                        class="w-full rounded-xl border-gray-300 text-sm dark:bg-gray-700 dark:text-white" required></textarea>
                    @error('replyMessage') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow">
                            💬 Enviar Respuesta
                        </button>
                    </div>
                </form>
            @else
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs font-bold text-amber-900">
                    🔒 Este tema de debate ha sido cerrado por el docente.
                </div>
            @endif
        </div>
    @else
        <!-- Listado de Temas de Debate -->
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                    <tr>
                        <th class="px-5 py-3.5">Tema de Debate</th>
                        <th class="px-5 py-3.5">Iniciado por</th>
                        <th class="px-5 py-3.5 text-center">Respuestas</th>
                        <th class="px-5 py-3.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($discussions as $disc)
                        <tr class="hover:bg-gray-50/75 dark:hover:bg-gray-700/30 transition">
                            <td class="px-5 py-4">
                                <button type="button" wire:click="selectDiscussion({{ $disc->id }})"
                                    class="font-bold text-indigo-700 hover:underline text-left">
                                    {{ $disc->is_pinned ? '📌 ' : '' }}{{ $disc->is_locked ? '🔒 ' : '' }}{{ $disc->name }}
                                </button>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <div class="font-bold text-gray-800 dark:text-gray-200">{{ $disc->author?->name }}</div>
                                <div class="text-gray-400">{{ $disc->created_at?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold">
                                    {{ max(0, $disc->posts->count() - 1) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" wire:click="selectDiscussion({{ $disc->id }})"
                                    class="px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold hover:bg-indigo-100">
                                    💬 Abrir
                                </button>
                                @if($canManage)
                                    <button type="button" wire:click="togglePin({{ $disc->id }})" title="Fijar / Desfijar"
                                        class="px-2 py-1 rounded-lg bg-amber-50 text-amber-800 text-xs font-bold">
                                        📌
                                    </button>
                                    <button type="button" wire:click="toggleLock({{ $disc->id }})" title="Cerrar / Abrir"
                                        class="px-2 py-1 rounded-lg bg-gray-100 text-gray-700 text-xs font-bold">
                                        {{ $disc->is_locked ? '🔓' : '🔒' }}
                                    </button>
                                @endif
                                @if($canManage || $disc->user_id === auth()->id())
                                    <button type="button" wire:click="deleteDiscussion({{ $disc->id }})"
                                        data-confirm="¿Eliminar este tema de debate?"
                                        class="px-2 py-1 rounded-lg bg-red-50 text-red-700 text-xs font-bold">
                                        🗑️
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-xs text-gray-400">
                                Aún no hay temas de debate en este foro. Haz clic en <strong>«➕ Nuevo Tema de Debate»</strong> para iniciar el primero.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
