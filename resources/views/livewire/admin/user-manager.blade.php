<div class="space-y-6">
    <!-- Header de Administración de Usuarios -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-purple-700 dark:bg-purple-950/50 dark:text-purple-300">
                👥 Cuentas, Carga Masiva CSV y Notificación de Examen por Correo
            </span>
            <h1 class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white">
                Gestión de Usuarios y Estudiantes
            </h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Marca uno o varios estudiantes con la casilla de verificación y pulsa <strong>"📧 Enviar Password por Email"</strong> para enviarles su usuario, contraseña y horario del examen habilitado.
            </p>
            @php
                $myInst = !auth()->user()->isSoftwareOwner() ? auth()->user()->institution : null;
                $myInstUsers = $myInst ? $myInst->activeUsersCount() : 0;
                $myInstLimit = $myInst ? (int) ($myInst->max_users ?? 0) : 0;
                $myInstFull  = $myInstLimit > 0 && $myInstUsers >= $myInstLimit;
            @endphp
            @if($myInst && $myInstLimit > 0)
                <div class="mt-2.5 inline-flex flex-wrap items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-extrabold {{ $myInstFull ? 'bg-red-50 border-red-300 text-red-800' : 'bg-indigo-50 border-indigo-200 text-indigo-900' }}">
                    <span>💼 {{ $myInst->plan?->name ?? __('Plan Activo') }}:</span>
                    <span>👥 {{ $myInstUsers }} / {{ $myInstLimit }} {{ __('usuarios activos') }}</span>
                    @if($myInstFull)
                        <span class="rounded bg-red-600 text-white px-2 py-0.5 text-[10px]">🚫 {{ __('Límite alcanzado — Cambia de plan') }}</span>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" wire:click="openSendEmailModal"
                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-2.5 text-xs font-extrabold text-white shadow-md transition">
                📧 Enviar Password por Email ({{ count($selectedUserIds) }})
            </button>

            <button type="button" wire:click="openBulkModal"
                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-extrabold text-white shadow hover:bg-emerald-500 transition">
                📥 Carga Masiva CSV + Generar Excel
            </button>

            <button type="button" wire:click="openCreateModal"
                class="inline-flex items-center gap-2 rounded-xl bg-purple-600 px-4 py-2.5 text-xs font-extrabold text-white shadow hover:bg-purple-500 transition">
                ➕ Registrar Usuario / Estudiante
            </button>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 p-4 text-sm font-bold text-emerald-800 border border-emerald-200 flex items-center justify-between gap-4">
            <span>{{ session('success') }}</span>
            @if(!empty($importedStudents))
                <button wire:click="downloadImportedExcel"
                    class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl text-xs font-extrabold shadow shrink-0">
                    📊 Descargar Nuevamente el Excel (.xls)
                </button>
            @endif
        </div>
    @endif

    @if (session()->has('error'))
        <div class="rounded-xl bg-red-50 p-4 text-sm font-bold text-red-800 border border-red-200">
            {{ session('error') }}
        </div>
    @endif

    @if($lastResetPasswordNotice)
        <div class="rounded-xl bg-amber-50 p-4 text-sm font-extrabold text-amber-900 border-2 border-amber-300 flex items-center justify-between gap-4 shadow-sm">
            <span>{{ $lastResetPasswordNotice }}</span>
            <button type="button" wire:click="$set('lastResetPasswordNotice', null)" class="text-amber-700 hover:text-amber-950 font-bold text-lg">&times;</button>
        </div>
    @endif

    <!-- Buscador y Controles de Selección de Estudiantes -->
    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            <input type="text" wire:model.live.debounce.300ms="search"
                placeholder="🔍 Buscar por nombre, usuario, documento o correo..."
                class="w-full sm:w-80 rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-purple-500 focus:ring-purple-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">

            <button type="button" wire:click="selectAllUsers"
                class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-extrabold transition">
                ☑️ Marcar Todos
            </button>

            @if(count($selectedUserIds) > 0)
                <button type="button" wire:click="clearSelectedUsers"
                    class="px-3 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition">
                    Limpiar ({{ count($selectedUserIds) }})
                </button>
            @endif
        </div>

        <div class="flex items-center gap-3">
            @if(count($selectedUserIds) > 0)
                <button type="button" wire:click="openSendEmailModal"
                    class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow transition">
                    📧 Enviar Password por Email a {{ count($selectedUserIds) }} seleccionado(s) →
                </button>
            @endif
            <span class="text-xs font-semibold text-gray-500">Mostrando {{ $users->count() }} de {{ $users->total() }}</span>
        </div>
    </div>

    <!-- Tabla de Usuarios con Checkbox -->
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:border-gray-700 dark:bg-gray-700/50 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-4 w-10 text-center">
                            ☑️
                        </th>
                        <th class="px-5 py-4">Nombre Completo</th>
                        <th class="px-5 py-4">Usuario de Acceso (Login)</th>
                        <th class="px-5 py-4">Correo Electrónico</th>
                        <th class="px-5 py-4">Rol / Institución</th>
                        <th class="px-5 py-4">Cursos</th>
                        <th class="px-5 py-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($users as $u)
                        @php
                            $roleName = $u->getRoleNames()->first() ?? 'student';
                            $isChecked = in_array((string) $u->id, $selectedUserIds) || in_array($u->id, $selectedUserIds);
                        @endphp
                        <tr wire:key="user-row-{{ $u->id }}" class="hover:bg-gray-50/75 dark:hover:bg-gray-700/30 transition {{ $isChecked ? 'bg-indigo-50/50' : '' }}">
                            <td class="px-4 py-4 text-center">
                                @if(!$u->isSoftwareOwner())
                                    <input type="checkbox" wire:model.live="selectedUserIds" value="{{ $u->id }}"
                                        class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                @endif
                            </td>
                            <td class="px-5 py-4 font-semibold text-gray-900 dark:text-white">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-tr from-indigo-500 to-purple-600 font-bold text-white text-xs shrink-0">
                                        {{ strtoupper(substr($u->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div>{{ $u->name }}</div>
                                        @if($u->document_id)
                                            <div class="text-[11px] text-gray-400 font-mono">Doc: {{ $u->document_id }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 border border-indigo-200 px-2.5 py-1 font-mono text-xs font-extrabold text-indigo-800 w-fit">
                                    👤 {{ $u->username ?? $u->email }}
                                </span>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-gray-600">
                                @if($u->email)
                                    <span class="text-gray-800 font-semibold">{{ $u->email }}</span>
                                @else
                                    <span class="text-gray-400 italic">— Sin correo —</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-md px-2.5 py-1 text-xs font-semibold 
                                    @if($u->isSoftwareOwner()) bg-amber-100 text-amber-900 border border-amber-300
                                    @elseif(in_array($roleName, ['admin', 'manager'])) bg-indigo-100 text-indigo-800
                                    @elseif(in_array($roleName, ['teacher', 'non_editing_teacher'])) bg-emerald-100 text-emerald-800
                                    @else bg-blue-100 text-blue-800
                                    @endif">
                                    @if($u->isSoftwareOwner()) 👑 Super Administrador
                                    @elseif(in_array($roleName, ['admin', 'manager'])) 🏫 Administrador Institucional
                                    @elseif($roleName === 'teacher') 👨‍🏫 Docente / Profesor
                                    @elseif($roleName === 'non_editing_teacher') 📋 Tutor / Auxiliar
                                    @else 🎓 Estudiante
                                    @endif
                                </span>
                                @if($u->institution)
                                    <div class="text-[11px] text-gray-500 mt-1">{{ $u->institution->name }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="font-bold text-gray-900 dark:text-white">{{ $u->enrollments->count() }}</span> asignatura(s)
                            </td>
                            <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                                @if(!$u->isSoftwareOwner())
                                    <button type="button" wire:click="openResetPasswordModal({{ $u->id }})"
                                        class="inline-flex items-center rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 border border-amber-200 hover:bg-amber-100">
                                        🔑 Restablecer Clave
                                    </button>
                                @endif
                                @if($u->id !== auth()->id())
                                    <button wire:click="deleteUser({{ $u->id }})"
                                        data-confirm="¿Estás seguro de eliminar este usuario?"
                                        class="inline-flex items-center rounded-lg bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100">
                                        🗑️ Eliminar
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400 italic">Sesión actual</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">
                                No se encontraron usuarios.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- ======================================================================================== -->
    <!-- MODAL: ENVIAR PASSWORD POR EMAIL CON HORARIO DE INICIO Y TERMINACIÓN DEL EXAMEN          -->
    <!-- ======================================================================================== -->
    @if($showEmailModal)
        <div class="fixed inset-0 flex items-center justify-center overflow-y-auto bg-black/70 p-4 backdrop-blur-sm" style="z-index: 9999;">
            <div class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl border border-gray-200 overflow-hidden my-8">
                <div class="bg-gradient-to-r from-indigo-900 via-indigo-800 to-purple-900 px-6 py-4 text-white flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-extrabold">📧 Enviar Usuario y Password por Email (Notificación de Examen Habilitado)</h3>
                        <p class="text-xs text-indigo-200">
                            Se enviará un correo estructurado con Usuario, Contraseña, Enlace de Ingreso y Fecha/Hora de Inicio y Terminación del Examen.
                        </p>
                    </div>
                    <button type="button" wire:click="$set('showEmailModal', false)" class="text-indigo-200 hover:text-white text-2xl font-bold">&times;</button>
                </div>

                <form wire:submit.prevent="sendCredentialsByEmail" class="p-6 space-y-5 max-h-[82vh] overflow-y-auto">
                    <!-- 1. Selección del Examen y Horario Oficial -->
                    <div class="p-4 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-4">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">
                            1. Datos del Examen Habilitado y Horario Oficial (Inicio y Terminación)
                        </h4>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-gray-700 mb-1">Seleccionar Examen de la Plataforma (Autocompleta los datos):</label>
                                <select wire:model.live="emailQuizActivityId" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                                    <option value="">— Personalizar nombre de evaluación manualmente —</option>
                                    @foreach($quizActivities as $qAct)
                                        <option value="{{ $qAct->id }}">
                                            [{{ $qAct->section?->course?->category?->name ?? 'General' }}] {{ $qAct->section?->course?->fullname }} — 📝 {{ $qAct->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Nombre del Examen Habilitado *</label>
                                <input type="text" wire:model="emailExamTitle"
                                    class="w-full rounded-xl border-gray-300 text-sm font-bold text-indigo-950" required>
                                @error('emailExamTitle') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Curso / Asignatura *</label>
                                <input type="text" wire:model="emailCourseName"
                                    class="w-full rounded-xl border-gray-300 text-sm" required>
                                @error('emailCourseName') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-extrabold text-emerald-800 mb-1">🟢 Fecha y Hora de Inicio del Examen *</label>
                                <input type="datetime-local" wire:model="emailStartDateTime"
                                    class="w-full rounded-xl border-2 border-emerald-400 bg-white text-sm font-bold text-emerald-950" required>
                                @error('emailStartDateTime') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-extrabold text-red-700 mb-1">🔴 Fecha y Hora de Terminación del Examen *</label>
                                <input type="datetime-local" wire:model="emailEndDateTime"
                                    class="w-full rounded-xl border-2 border-red-400 bg-white text-sm font-bold text-red-950" required>
                                @error('emailEndDateTime') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Indicaciones Adicionales en el Correo (Opcional):</label>
                            <input type="text" wire:model="emailCustomNote"
                                placeholder="Ej: Ingresa 5 minutos antes de la hora de inicio..."
                                class="w-full rounded-xl border-gray-300 text-xs">
                        </div>

                        <div>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="regeneratePasswordOnSend" class="rounded text-indigo-600 h-4 w-4">
                                <span class="text-xs font-bold text-gray-800">
                                    🔄 Generar una nueva contraseña aleatoria al enviar (si lo dejas desmarcado se enviará su contraseña actual)
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- 2. Lista de Estudiantes Seleccionados (Permite completar el correo si alguno no tenía) -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-gray-700">
                            2. Estudiantes Seleccionados ({{ $selectedUsersPreview->count() }}) — Verifica su Correo Destino:
                        </h4>

                        <div class="max-h-52 overflow-y-auto border border-gray-200 rounded-xl divide-y divide-gray-100">
                            @foreach($selectedUsersPreview as $su)
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-4 py-2.5 bg-white text-xs">
                                    <div>
                                        <span class="font-bold text-gray-900">{{ $su->name }}</span>
                                        <span class="ml-2 px-2 py-0.5 rounded bg-indigo-50 text-indigo-800 font-mono font-bold">
                                            👤 {{ $su->username }}
                                        </span>
                                        <span class="ml-1 px-2 py-0.5 rounded bg-gray-100 text-gray-600 font-mono text-[11px]">
                                            🔒 Contraseña protegida
                                        </span>
                                    </div>
                                    <div class="w-full sm:w-64">
                                        <input type="email" wire:model="quickEmails.{{ $su->id }}"
                                            placeholder="Ingresa el correo del estudiante..."
                                            class="w-full rounded-lg border {{ empty($quickEmails[$su->id]) ? 'border-amber-400 bg-amber-50/40' : 'border-gray-300' }} px-2.5 py-1 text-xs font-mono">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 3. Vista Previa de Estructura del Mensaje que Recibirá el Estudiante -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                        <div class="font-extrabold uppercase tracking-wider text-slate-600 text-[11px]">
                            👁️ Vista Previa del Mensaje de Correo Electrónico:
                        </div>
                        <div class="bg-white p-4 rounded-xl border border-gray-200 space-y-2 text-gray-700">
                            <p>Estimado(a) estudiante <strong>[Nombre del Estudiante]</strong>,</p>
                            <p>Te informamos que tu evaluación académica <strong>«{{ $emailExamTitle }}»</strong> del curso <strong>{{ $emailCourseName }}</strong> ya se encuentra <strong>habilitada</strong> en la plataforma.</p>
                            <div class="p-2.5 rounded-lg bg-blue-50 border-l-4 border-blue-600 text-blue-950 space-y-0.5">
                                <div>🟢 <strong>Fecha y Hora de Inicio:</strong> {{ $emailStartDateTime ? date('d/m/Y h:i A', strtotime($emailStartDateTime)) : '—' }}</div>
                                <div>🔴 <strong>Fecha y Hora de Terminación:</strong> {{ $emailEndDateTime ? date('d/m/Y h:i A', strtotime($emailEndDateTime)) : '—' }}</div>
                            </div>
                            <div class="p-2.5 rounded-lg bg-indigo-50 border border-dashed border-indigo-400 text-indigo-950 space-y-0.5">
                                <div>👤 <strong>Usuario de Acceso:</strong> <span class="font-mono">[usuario_estudiante]</span></div>
                                <div>🔒 <strong>Contraseña:</strong> <span class="font-mono">[contraseña_estudiante]</span></div>
                                <div>🌐 <strong>Enlace de Ingreso:</strong> {{ route('login') }}</div>
                            </div>
                        </div>
                    </div>

                    @if(!empty($lastEmailedList))
                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-300 space-y-2">
                            <div class="text-xs font-extrabold text-emerald-900">
                                ✅ Correos Enviados Exitosamente ({{ count($lastEmailedList) }}):
                            </div>
                            <div class="max-h-40 overflow-y-auto">
                                <table class="min-w-full text-xs">
                                    <thead>
                                        <tr class="text-left text-emerald-800 border-b border-emerald-200">
                                            <th class="py-1">Estudiante</th>
                                            <th class="py-1">Correo</th>
                                            <th class="py-1">Usuario</th>
                                            <th class="py-1">Estado Contraseña</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($lastEmailedList as $em)
                                            <tr class="border-b border-emerald-100">
                                                <td class="py-1 font-bold">{{ $em['name'] }}</td>
                                                <td class="py-1 font-mono">{{ $em['email'] }}</td>
                                                <td class="py-1 font-mono font-bold text-indigo-800">{{ $em['username'] }}</td>
                                                <td class="py-1 font-mono text-gray-500">🔒 Enviada al correo</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end gap-3 pt-3 border-t">
                        <button type="button" wire:click="$set('showEmailModal', false)"
                            class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700">
                            Cerrar
                        </button>
                        <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-md">
                            📨 Enviar Usuario y Password por Email Ahora
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL 1: REGISTRAR USUARIO / ESTUDIANTE INDIVIDUAL (SIN OBLIGAR CORREO)   -->
    <!-- ========================================================================= -->
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/60 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-gray-200">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-xl font-extrabold text-gray-900">
                            👤 Registrar Nuevo Estudiante / Usuario
                        </h3>
                        <p class="text-xs text-gray-500">El estudiante ingresará a la plataforma con su <strong>Usuario de Acceso</strong> (o correo Electrónico).</p>
                    </div>
                    <button wire:click="$set('showCreateModal', false)" class="text-gray-400 hover:text-gray-600 text-xl font-bold">✕</button>
                </div>

                <form wire:submit.prevent="createUser" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700">Nombre Completo del Estudiante o Usuario *</label>
                        <input type="text" wire:model.live.debounce.300ms="name" placeholder="Ej: Juan Sebastián Pérez"
                            class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm" required>
                        @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-extrabold text-indigo-800">Usuario de Acceso (Login) *</label>
                            <input type="text" wire:model="username" placeholder="Ej: juan.perez24"
                                class="mt-1 w-full rounded-xl border-2 border-indigo-400 bg-indigo-50/40 px-3 py-2 text-sm font-mono font-bold text-indigo-900" required>
                            @error('username') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700">N° Documento / Código (Opcional)</label>
                            <input type="text" wire:model="document_id" placeholder="Ej: 1020304050"
                                class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-extrabold text-emerald-800">Contraseña Asignada *</label>
                            <input type="password" wire:model="password" placeholder="Contraseña oculta"
                                class="mt-1 w-full rounded-xl border-2 border-emerald-400 bg-emerald-50/40 px-3 py-2 text-sm font-mono font-bold text-emerald-900" required>
                            @error('password') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-500">Correo Electrónico </label>
                            <input type="email" wire:model="email" placeholder="Para envío por email..."
                                class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    @if(auth()->user()->isSoftwareOwner() && $institutions->isNotEmpty())
                        <div>
                            <label class="block text-xs font-bold text-gray-700">Institución a la que Pertenece *</label>
                            <select wire:model="selectedInstitutionId" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                                @foreach($institutions as $inst)
                                    <option value="{{ $inst->id }}">{{ $inst->name }} ({{ $inst->code }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700">Rol en la Institución</label>
                            <select wire:model="selectedRole" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                                @foreach($roles as $role)
                                    <option value="{{ $role->name }}">
                                        @if($role->name === 'manager') 🏫 Administrador de la Institución
                                        @elseif($role->name === 'teacher') 👨‍🏫 Profesor / Docente
                                        @elseif($role->name === 'non_editing_teacher') 📋 Profesor Auxiliar / Tutor
                                        @else 🎓 Estudiante / Alumno
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700">Matricular de una vez en Curso</label>
                            <select wire:model="enrollCourseId" class="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                                <option value="">— No matricular aún —</option>
                                @foreach($courses as $c)
                                    <option value="{{ $c->id }}">{{ $c->fullname }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Foto de Perfil o Avatar (Opcional — también editable por el estudiante/admin en su Perfil) --}}
                    @php $userAvatarPresets = \App\Models\User::avatarPresets(); @endphp
                    <div class="rounded-xl border border-purple-200 bg-purple-50/40 p-3 space-y-2.5">
                        <label class="block text-xs font-bold text-purple-900">
                            📸 {{ __('Foto de Perfil o Avatar (Opcional)') }}
                        </label>
                        <input type="file" wire:model="avatarUpload" accept="image/jpeg,image/png,image/webp,image/gif"
                            class="block w-full text-xs text-gray-600 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-purple-600 file:text-white hover:file:bg-purple-700">
                        @error('avatarUpload') <span class="text-xs text-red-600 block">{{ $message }}</span> @enderror
                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            <span class="text-[11px] font-semibold text-gray-600 mr-1">{{ __('O elegir avatar:') }}</span>
                            @foreach($userAvatarPresets as $pKey => $pMeta)
                                <button type="button" wire:click="$set('avatarPreset', '{{ $pKey }}')"
                                    class="h-8 w-8 rounded-full bg-gradient-to-br {{ $pMeta['bg'] }} flex items-center justify-center text-sm shadow transition hover:scale-110 {{ $avatarPreset === $pKey ? 'ring-2 ring-purple-600 scale-110' : 'opacity-80 hover:opacity-100' }}">
                                    {{ $pMeta['emoji'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                        <button type="button" wire:click="$set('showCreateModal', false)" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-bold text-gray-700">
                            Cancelar
                        </button>
                        <button type="submit" class="rounded-xl bg-purple-600 px-5 py-2 text-xs font-extrabold text-white shadow hover:bg-purple-500">
                            💾 Guardar Usuario
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL 2: CARGA MASIVA CSV + GENERACIÓN DE CONTRASEÑAS + DESCARGA EXCEL    -->
    <!-- ========================================================================= -->
    @if($showBulkModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/60 p-4 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-gray-200 overflow-hidden my-8">
                <div class="bg-emerald-800 px-6 py-4 text-white flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-extrabold">📥 Carga Masiva de Estudiantes por CSV + Descarga de Excel</h3>
                        <p class="text-xs text-emerald-100">Genera automáticamente el Usuario y Contraseña para cada estudiante y descarga el Excel listo para entregar.</p>
                    </div>
                    <button wire:click="$set('showBulkModal', false)" class="text-emerald-200 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <div class="p-6 space-y-5 max-h-[82vh] overflow-y-auto">
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-emerald-900">
                            <strong>📄 Formato del Archivo CSV:</strong>
                            <p class="mt-0.5">Columna 1: <strong>Nombre Completo</strong> • Columna 2 (opcional): <strong>Documento o Usuario</strong> • Columna 3 (opcional): <strong>Correo</strong>.</p>
                        </div>
                        <button type="button" wire:click="downloadCsvTemplate"
                            class="px-3.5 py-2 bg-white hover:bg-emerald-100 text-emerald-800 border border-emerald-300 rounded-xl text-xs font-extrabold shrink-0 shadow-sm">
                            ⬇️ Descargar Plantilla CSV
                        </button>
                    </div>

                    <form wire:submit.prevent="processBulkCsv" class="space-y-4">
                        @if(auth()->user()->isSoftwareOwner() && $institutions->isNotEmpty())
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Institución Destino *</label>
                                <select wire:model="bulkInstitutionId" class="w-full rounded-xl border-gray-300 text-sm">
                                    @foreach($institutions as $inst)
                                        <option value="{{ $inst->id }}">{{ $inst->name }} ({{ $inst->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Matricular automáticamente a todos en el Curso (Opcional):</label>
                            <select wire:model="bulkCourseId" class="w-full rounded-xl border-gray-300 text-sm">
                                <option value="">— Solo crear cuentas de estudiantes (matricular después) —</option>
                                @foreach($courses as $c)
                                    <option value="{{ $c->id }}">{{ $c->fullname }} ({{ $c->shortname }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="p-4 rounded-xl border-2 border-dashed border-emerald-400 bg-emerald-50/30">
                            <label class="block text-xs font-extrabold text-emerald-900 mb-2">
                                Seleccionar Archivo CSV con el Listado de Estudiantes *
                            </label>
                            <input type="file" wire:model="csvFile" accept=".csv,.txt"
                                class="block w-full text-xs text-gray-700 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700" required>
                            @error('csvFile') <span class="text-xs text-red-600 block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex justify-end gap-3 pt-2 border-t">
                            <button type="button" wire:click="$set('showBulkModal', false)"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700">
                                Cerrar
                            </button>
                            <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md">
                                🚀 Procesar CSV, Crear Contraseñas y Descargar Excel (.xls)
                            </button>
                        </div>
                    </form>

                    @if(!empty($importedStudents))
                        <div class="pt-4 border-t border-gray-200 space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-extrabold uppercase text-emerald-800">
                                    ✅ {{ count($importedStudents) }} Estudiantes Creados — Vista Previa de Credenciales:
                                </h4>
                                <button type="button" wire:click="downloadImportedExcel"
                                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-extrabold shadow">
                                    📊 Descargar Excel (.xls) con Nombres, Usuarios y Contraseñas
                                </button>
                            </div>
                            <div class="max-h-56 overflow-y-auto border rounded-xl">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 font-bold text-gray-600">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Nombre</th>
                                            <th class="px-3 py-2 text-left">Usuario</th>
                                            <th class="px-3 py-2 text-left">Contraseña</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach($importedStudents as $row)
                                            <tr>
                                                <td class="px-3 py-2 font-semibold text-gray-900">{{ $row['name'] }}</td>
                                                <td class="px-3 py-2 font-mono font-bold text-indigo-700">{{ $row['username'] }}</td>
                                                <td class="px-3 py-2 font-mono text-gray-500">•••••••• (Solo en el Excel descargado)</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- MODAL 3: RESTABLECER CONTRASEÑA POR EL ADMINISTRADOR (ALUMNOS SIN EMAIL)  -->
    <!-- ========================================================================= -->
    @if($showResetPasswordModal)
        <div class="fixed inset-0 flex items-center justify-center bg-black/65 p-4 backdrop-blur-sm" style="z-index: 9999;">
            <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-amber-200 overflow-hidden">
                <div class="bg-gradient-to-r from-amber-600 to-orange-600 px-6 py-4 text-white flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-extrabold">🔑 Restablecer Contraseña</h3>
                        <p class="text-xs text-amber-100">{{ $resetPasswordUserName }} ({{ $resetPasswordUsername }})</p>
                    </div>
                    <button type="button" wire:click="$set('showResetPasswordModal', false)" class="text-amber-100 hover:text-white text-xl font-bold">&times;</button>
                </div>

                <form wire:submit.prevent="confirmResetPassword" class="p-6 space-y-4">
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                        ℹ️ Ideal para estudiantes que no tienen correo electrónico. Asigna o genera una nueva contraseña para entregársela directamente.
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-gray-700">Nueva Contraseña *</label>
                            <button type="button" wire:click="generateNewAdminPassword"
                                class="text-xs font-extrabold text-indigo-600 hover:underline">
                                🎲 Generar Aleatoria
                            </button>
                        </div>
                        <input type="text" wire:model="newAdminPassword"
                            class="w-full rounded-xl border-2 border-amber-300 px-3.5 py-2 text-sm font-mono font-bold text-gray-900" required>
                        @error('newAdminPassword') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-gray-100">
                        <button type="button" wire:click="$set('showResetPasswordModal', false)"
                            class="px-4 py-2 rounded-xl border border-gray-300 text-xs font-bold text-gray-700">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold shadow">
                            💾 Guardar Nueva Contraseña
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
