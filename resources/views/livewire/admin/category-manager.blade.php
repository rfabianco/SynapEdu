<div class="space-y-6">
    <!-- Cabecera de Administración de Categorías -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                📁 Organización Académica
            </span>
            <h1 class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white">
                Categorías de Cursos
            </h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Crea y organiza categorías y subcategorías jerárquicas para clasificar todas las asignaturas de tu institución.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.courses') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-gray-300 px-4 py-2.5 text-xs font-bold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700 transition">
                📚 Ir a Cursos
            </a>
            <button wire:click="openCreateModal"
                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow hover:bg-emerald-500 focus:outline-none transition">
                <span>➕</span> Nueva Categoría
            </button>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="rounded-xl bg-red-50 p-4 text-sm font-medium text-red-800 border border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800">
            {{ session('error') }}
        </div>
    @endif

    <!-- Tabla de Categorías -->
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:border-gray-700 dark:bg-gray-700/50 dark:text-gray-300">
                    <tr>
                        <th class="px-6 py-4">Orden</th>
                        <th class="px-6 py-4">Nombre de la Categoría</th>
                        <th class="px-6 py-4">Categoría Padre</th>
                        <th class="px-6 py-4">Descripción</th>
                        <th class="px-6 py-4 text-center">Cursos Asociados</th>
                        <th class="px-6 py-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($categories as $cat)
                        <tr class="hover:bg-gray-50/75 dark:hover:bg-gray-700/30 transition">
                            <td class="px-6 py-4 font-mono text-xs text-gray-500">
                                #{{ $cat->sort_order }}
                            </td>
                            <td class="px-6 py-4 font-bold text-gray-900 dark:text-white">
                                <div class="flex items-center gap-2">
                                    <span class="text-lg">📁</span>
                                    <div>
                                        <div>{{ $cat->name }}</div>
                                        <div class="text-[11px] font-mono font-normal text-gray-400">/{{ $cat->slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($cat->parent)
                                    <span class="rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300">
                                        ↳ {{ $cat->parent->name }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">Categoría Principal (Raíz)</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-500 max-w-xs truncate">
                                {{ $cat->description ?: 'Sin descripción' }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center justify-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    {{ $cat->courses->count() }} curso(s)
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <button wire:click="openEditModal({{ $cat->id }})"
                                    class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:text-indigo-300">
                                    ✏️ Editar
                                </button>
                                <button wire:click="deleteCategory({{ $cat->id }})"
                                    data-confirm="{{ __('¿Seguro que deseas eliminar la categoría') }} '{{ $cat->name }}'?"
                                    class="inline-flex items-center rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100 dark:bg-red-950/40 dark:text-red-300">
                                    🗑️ Eliminar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                No hay categorías registradas. Haz clic en <strong>"➕ Nueva Categoría"</strong> para crear la primera.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($categories->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $categories->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Crear / Editar Categoría -->
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800 dark:border dark:border-gray-700">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-700">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">
                        {{ $editingId ? '✏️ Editar Categoría del Curso' : '➕ Nueva Categoría del Curso' }}
                    </h3>
                    <button wire:click="$set('showModal', false)" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        ✕
                    </button>
                </div>

                <form wire:submit.prevent="saveCategory" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Nombre de la Categoría <span class="text-red-500">*</span>
                        </label>
                        <input type="text" wire:model="name"
                            placeholder="Ej: Ciencias Básicas, Ingeniería, Idiomas, Posgrados..."
                            class="mt-1 w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            required>
                        @error('name') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Categoría Superior (Padre)</label>
                            <select wire:model="parent_id"
                                class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value="">— Superior / Principal (Raíz) —</option>
                                @foreach($allCategories as $parentCat)
                                    @if($parentCat->id !== $editingId)
                                        <option value="{{ $parentCat->id }}">{{ $parentCat->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Orden</label>
                            <input type="number" wire:model="sort_order" min="0"
                                class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Descripción de la Categoría</label>
                        <textarea wire:model="description" rows="3"
                            placeholder="Describe qué tipo de asignaturas o programas pertenecen a esta categoría..."
                            class="mt-1 w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" wire:click="$set('showModal', false)"
                            class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow hover:bg-emerald-500">
                            {{ $editingId ? 'Guardar Cambios' : 'Crear Categoría' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

