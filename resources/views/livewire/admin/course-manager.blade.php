<div class="space-y-6">
    <!-- Header de Administración de Cursos -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300">
                ⚙️ Gestión Académica
            </span>
            <h1 class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white">
                Administración de Cursos y Categorías
            </h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Crea nuevas categorías y asignaturas académicas para tu institución.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.categories') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm font-bold text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-300 transition">
                <span>📁</span> Ver Módulo Categorías ({{ $categories->count() }})
            </a>

            <button 
                wire:click="openCategoryModal"
                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow hover:bg-emerald-500 focus:outline-none transition">
                <span>➕</span> Nueva Categoría
            </button>

            <button 
                wire:click="openCreateModal"
                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white shadow hover:bg-indigo-500 focus:outline-none transition">
                <span>➕</span> Crear Nuevo Curso
            </button>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <!-- Bloque Visual de Categorías Activas -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 flex items-center gap-2">
                <span>📁</span> Categorías de Cursos Disponibles
            </h3>
            <a href="{{ route('admin.categories') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                Gestionar todas las categorías →
            </a>
        </div>
        <div class="flex flex-wrap gap-2.5">
            @foreach($categories as $cat)
                <div class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-700/60 dark:text-gray-200">
                    <span>📁 {{ $cat->name }}</span>
                    <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-bold text-indigo-700 dark:bg-indigo-900 dark:text-indigo-300">
                        {{ $cat->courses_count ?? 0 }}
                    </span>
                </div>
            @endforeach
            <button wire:click="openCategoryModal" class="inline-flex items-center gap-1 rounded-xl border border-dashed border-emerald-400 bg-emerald-50/50 px-3.5 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-100 dark:text-emerald-300 transition">
                + Agregar categoría
            </button>
        </div>
    </div>

    <!-- Tabla de Cursos -->
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:border-gray-700 dark:bg-gray-700/50 dark:text-gray-300">
                    <tr>
                        <th class="px-6 py-4">Nombre del Curso</th>
                        <th class="px-6 py-4">Código / Corto</th>
                        <th class="px-6 py-4">Categoría</th>
                        <th class="px-6 py-4">Matriculados</th>
                        <th class="px-6 py-4">Estado</th>
                        <th class="px-6 py-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($courses as $course)
                        <tr class="hover:bg-gray-50/75 dark:hover:bg-gray-700/30 transition">
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white">
                                <a href="{{ route('course.show', $course->id) }}" class="inline-flex items-center gap-3 hover:text-indigo-600 dark:hover:text-indigo-400">
                                    @php $rowMedia = $course->resolvedCoverMedia(); @endphp
                                    @if($rowMedia)
                                        @if($rowMedia['kind'] === 'image')
                                            <img src="{{ $rowMedia['src'] }}" alt="{{ $course->fullname }}"
                                                class="h-10 w-10 rounded-xl object-cover border border-gray-200 dark:border-gray-600 shrink-0 shadow-sm" decoding="sync">
                                        @elseif(!empty($rowMedia['thumb']))
                                            <img src="{{ $rowMedia['thumb'] }}" alt="{{ $course->fullname }}"
                                                class="h-10 w-10 rounded-xl object-cover border border-gray-200 dark:border-gray-600 shrink-0 shadow-sm" decoding="sync">
                                        @else
                                            <div class="h-10 w-10 rounded-xl bg-indigo-900 text-white font-extrabold flex items-center justify-center text-base shrink-0 shadow-sm">
                                                🎬
                                            </div>
                                        @endif
                                    @else
                                        <div class="h-10 w-10 rounded-xl bg-indigo-100 text-indigo-700 font-extrabold flex items-center justify-center text-xs shrink-0">
                                            {{ strtoupper(substr($course->shortname ?: $course->fullname, 0, 2)) }}
                                        </div>
                                    @endif
                                    <span>{{ $course->fullname }}</span>
                                </a>
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-gray-500">
                                {{ $course->shortname }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                    {{ $course->category->name ?? 'Sin categoría' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-medium text-gray-900 dark:text-white">{{ $course->enrollments->count() }}</span> usuarios
                            </td>
                            <td class="px-6 py-4">
                                <button type="button" wire:click="toggleVisibility({{ $course->id }})"
                                    title="{{ $course->is_published ? 'Clic para ocultar el curso a los estudiantes' : 'Clic para hacer visible el curso a los estudiantes' }}"
                                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold transition shadow-sm border
                                    {{ $course->is_published
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800'
                                        : 'bg-amber-50 text-amber-800 border-amber-300 hover:bg-amber-100 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800' }}">
                                    <span>{{ $course->is_published ? '👁️ Visible' : '🙈 Oculto' }}</span>
                                </button>
                            </td>
                            <td class="px-6 py-4 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('course.show', $course->id) }}" class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:text-indigo-300">
                                    Ver Aula →
                                </a>
                                <button type="button" wire:click="openEditModal({{ $course->id }})"
                                    class="inline-flex items-center rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 hover:bg-amber-100 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800">
                                    ✏️ Editar
                                </button>
                                <button 
                                    wire:click="deleteCourse({{ $course->id }})" 
                                    data-confirm="¿Estás seguro de eliminar este curso y todos sus contenidos?"
                                    class="inline-flex items-center rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100 dark:bg-red-950/40 dark:text-red-300">
                                    🗑️ Eliminar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">
                                No hay cursos creados todavía. Pulsa "Crear Nuevo Curso" para empezar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($courses->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $courses->links() }}
            </div>
        @endif
    </div>

    <!-- Modal para Crear Nuevo Curso -->
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800 dark:border dark:border-gray-700">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-700">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">
                        {{ $editingCourseId ? '✏️ Editar Curso' : 'Crear Nuevo Curso' }}
                    </h3>
                    <button wire:click="$set('showCreateModal', false)" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        ✕
                    </button>
                </div>

                <form wire:submit.prevent="createCourse" class="mt-4 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Nombre completo del curso *</label>
                            <input type="text" wire:model="fullname" placeholder="Ej: Matemáticas Avanzadas I" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white" required>
                            @error('fullname') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Nombre corto / Código *</label>
                            <input type="text" wire:model="shortname" placeholder="MAT-101" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm uppercase focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white" required>
                            @error('shortname') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Categoría del curso *</label>
                                <button type="button" wire:click="openCategoryModal" class="text-[11px] font-bold text-emerald-600 hover:underline">
                                    + Nueva categoría
                                </button>
                            </div>
                            <select wire:model="category_id" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Formato del curso</label>
                            <select wire:model="format" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value="topics">Formato de Temas</option>
                                <option value="weeks">Formato Semanal</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Descripción / Resumen</label>
                        <textarea wire:model="summary" rows="3" placeholder="Objetivos y temario general del curso..." class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                    </div>

                    <div class="p-3.5 rounded-xl bg-indigo-50/50 border border-indigo-200 dark:bg-gray-700/40 dark:border-gray-600 space-y-3">
                        <label class="block text-xs font-bold text-indigo-900 dark:text-indigo-200">
                            🖼️ {{ __('Banner / Imagen, GIF o Video del Curso (Opcional)') }}
                        </label>
                        <input type="file" wire:model="courseIconUpload" accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/ogg"
                            class="block w-full text-xs text-gray-600 file:mr-4 file:py-1.5 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                        <div wire:loading wire:target="courseIconUpload" class="text-[11px] font-bold text-indigo-700">
                            ⏳ {{ __('Subiendo archivo...') }}
                        </div>
                        @error('courseIconUpload') <span class="text-xs text-red-500 block">{{ $message }}</span> @enderror

                        <div class="pt-2 border-t border-indigo-200/70 space-y-2">
                            <label class="block text-xs font-extrabold text-indigo-950 dark:text-indigo-200">
                                🔗 {{ __('O añadir Imagen, GIF o Video de YouTube por Enlace (URL):') }}
                            </label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <select wire:model.live="coverMediaType"
                                    class="sm:w-44 rounded-xl border border-indigo-300 bg-white px-3 py-2 text-xs font-bold text-gray-800 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="image">🖼️ {{ __('Imagen') }}</option>
                                    <option value="gif">✨ GIF</option>
                                    <option value="video">🎬 {{ __('Video / YouTube') }}</option>
                                </select>
                                <input type="url" wire:model.live.debounce.300ms="coverMediaUrl"
                                    placeholder="{{ __('https://... (URL de imagen, .gif, .mp4 o YouTube)') }}"
                                    class="flex-1 rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            </div>
                            @error('coverMediaUrl') <span class="text-xs text-red-500 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-1">
                            <div>
                                <label class="block text-[11px] font-bold text-indigo-900 dark:text-indigo-200 mb-1">📐 {{ __('Modo de Ajuste') }}</label>
                                <select wire:model.live="cover_fit" class="w-full rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-xs font-semibold dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="contain">{{ __('Proporcional (Sin recortes ni distorsión)') }}</option>
                                    <option value="cover">{{ __('Llenar ancho completo (Panorámico)') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-indigo-900 dark:text-indigo-200 mb-1">↕️ {{ __('Altura en el Aula') }}</label>
                                <select wire:model.live="cover_height" class="w-full rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-xs font-semibold dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="160px">{{ __('Compacto (160px)') }}</option>
                                    <option value="240px">{{ __('Mediano (240px)') }}</option>
                                    <option value="320px">{{ __('Grande (320px)') }}</option>
                                    <option value="420px">{{ __('Extra Grande (420px)') }}</option>
                                    <option value="auto">{{ __('Original (Automático)') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-indigo-900 dark:text-indigo-200 mb-1">↔️ {{ __('Ancho Máximo') }}</label>
                                <select wire:model.live="cover_width" class="w-full rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-xs font-semibold dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <option value="100%">{{ __('Ancho completo (100%)') }}</option>
                                    <option value="80%">80%</option>
                                    <option value="60%">60%</option>
                                    <option value="600px">600px</option>
                                    <option value="400px">400px</option>
                                </select>
                            </div>
                        </div>

                        @php
                            $previewRaw = $courseIconUpload
                                ? $courseIconUpload->temporaryUrl()
                                : (trim($coverMediaUrl) !== '' ? trim($coverMediaUrl) : $existingCoverImage);
                            $previewVideo = $previewRaw ? \App\Support\HtmlMediaOptimizer::resolveVideoEmbed($previewRaw, false) : null;
                            $previewIsUploadVideo = $courseIconUpload && str_starts_with((string) $courseIconUpload->getMimeType(), 'video/');
                        @endphp
                        @if($previewRaw)
                            <div class="pt-1 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-emerald-700 dark:text-emerald-300 font-bold">
                                        👁️ {{ __('Vista previa compacta (mantiene proporción y animación GIF):') }}
                                    </span>
                                    <button type="button" wire:click="removeCourseCover"
                                        class="inline-flex items-center gap-1 rounded-lg bg-red-50 border border-red-200 px-2.5 py-1 text-[11px] font-extrabold text-red-700 hover:bg-red-100 transition">
                                        🗑️ {{ __('Eliminar imagen / GIF') }}
                                    </button>
                                </div>
                                <div class="relative w-full rounded-xl bg-slate-100 dark:bg-slate-900 border border-indigo-200 overflow-hidden flex items-center justify-center p-2 max-h-40">
                                    @if($previewIsUploadVideo || ($previewVideo && $previewVideo['kind'] === 'video'))
                                        <video src="{{ $previewRaw }}" controls muted playsinline
                                            class="max-h-36 w-auto max-w-full object-contain rounded-lg block"></video>
                                    @elseif($previewVideo && $previewVideo['kind'] === 'iframe')
                                        <div class="w-64 aspect-video rounded-lg overflow-hidden bg-slate-950">
                                            <iframe src="{{ $previewVideo['src'] }}" class="w-full h-full" frameborder="0" allowfullscreen></iframe>
                                        </div>
                                    @elseif($coverMediaType === 'video' && trim($coverMediaUrl) !== '' && !$courseIconUpload)
                                        <div class="p-3 text-center text-xs font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg">
                                            ⚠️ {{ __('Este enlace no corresponde a un video de YouTube, Vimeo o archivo .mp4/.webm. Pega el enlace directo del video (ej: https://www.youtube.com/watch?v=...).') }}
                                        </div>
                                    @else
                                        <img src="{{ $previewRaw }}" alt="Preview"
                                            class="max-h-36 w-auto max-w-full object-contain rounded-lg block">
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Clave de automatriculación (Opcional)</label>
                            <input type="text" wire:model="enrollment_key" placeholder="Contraseña para auto-inscripción" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>

                        <div class="flex items-center pt-6">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="is_published" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600">
                                <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Hacer visible el curso inmediatamente</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" wire:click="$set('showCreateModal', false)" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                            Cancelar
                        </button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white shadow hover:bg-indigo-500">
                            {{ $editingCourseId ? '💾 Guardar Cambios del Curso' : 'Guardar Curso' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal para Crear Categoría Rápida (Renderizado encima del modal de curso con z-index superior) -->
    @if($showCategoryModal)
        <div class="fixed inset-0 flex items-center justify-center overflow-y-auto bg-black/60 p-4 backdrop-blur-sm" style="z-index: 9999;">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border-2 border-emerald-500 dark:bg-gray-800 dark:border-emerald-500">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-700">
                    <h3 class="text-lg font-extrabold text-gray-900 dark:text-white">
                        📁 Crear Nueva Categoría del Curso
                    </h3>
                    <button type="button" wire:click="$set('showCategoryModal', false)" class="text-gray-400 hover:text-gray-600 text-lg font-bold">
                        ✕
                    </button>
                </div>

                <form wire:submit.prevent="createCategory" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Nombre de la Categoría *</label>
                        <input type="text" wire:model="newCategoryName" placeholder="Ej: Ciencias Exactas, Idiomas, Salud..." class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" required>
                        @error('newCategoryName') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Descripción</label>
                        <textarea wire:model="newCategoryDescription" rows="2" placeholder="Descripción opcional..." class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" wire:click="$set('showCategoryModal', false)" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700">
                            Cancelar
                        </button>
                        <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow hover:bg-emerald-500">
                            Guardar Categoría
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
