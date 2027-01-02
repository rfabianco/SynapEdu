<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Cabecera SaaS Multi-Institución (Super Administrador) -->
        <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-indigo-900 rounded-2xl p-6 text-white shadow-lg flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 text-xs font-extrabold uppercase tracking-wider bg-amber-400 text-slate-950 rounded-full">
                        👑 Panel Super Administrador
                    </span>
                    <span class="text-xs text-indigo-200">Control de Suscripciones, Fechas y Cortes de Servicio</span>
                </div>
                <h1 class="text-2xl font-extrabold mt-2">🏢 Gestión de Instituciones, Colegios y Universidades</h1>
                <p class="text-indigo-200 text-sm mt-0.5">
                    Administra las instituciones clientes, sus pagos mensuales, fechas de inicio/fin y el acceso activo o corte automático de la plataforma.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button wire:click="openAllPaymentsModal"
                    class="px-4 py-3 bg-indigo-500 hover:bg-indigo-400 text-white font-extrabold rounded-xl shadow-md transition flex items-center gap-2 text-sm">
                    📊 {{ __('Historial de Pagos') }}
                </button>
                <button wire:click="openPlansModal"
                    class="px-4 py-3 bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold rounded-xl shadow-md transition flex items-center gap-2 text-sm">
                    💼 {{ __('Planes y Precios Mensuales') }}
                </button>
                <button wire:click="openCreateModal"
                    class="px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-bold rounded-xl shadow-md transition flex items-center gap-2 text-sm">
                    ➕ Nueva Institución Cliente
                </button>
            </div>
        </div>

        @if (session()->has('status'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-xl shadow-sm font-medium flex items-center justify-between">
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Tarjetas de Control Financiero y Estado de Servicio -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Instituciones</span>
                <div class="text-3xl font-extrabold text-gray-900 mt-1">{{ $totalInstitutions }}</div>
                <span class="text-xs text-gray-500 mt-1 block">Escuelas, Colegios y Universidades</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-emerald-200 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Servicio Activo (Al Día)</span>
                <div class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $activeCount }}</div>
                <span class="text-xs text-gray-500 mt-1 block">Con acceso habilitado a la plataforma</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-red-200 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-red-600">Servicio Cortado / Vencido</span>
                <div class="text-3xl font-extrabold text-red-600 mt-1">{{ $cutCount }}</div>
                <span class="text-xs text-gray-500 mt-1 block">Bloqueadas por falta de pago o fecha fin</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-indigo-200 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Recaudo Este Mes / Histórico</span>
                <div class="text-2xl font-extrabold text-indigo-900 mt-1">${{ number_format($monthlyRevenue, 0, ',', '.') }}</div>
                <span class="text-xs text-gray-500 mt-1 block">Total acumulado: ${{ number_format($totalRevenue, 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Barra de Búsqueda y Filtros -->
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-col sm:flex-row gap-4 justify-between items-center">
            <div class="w-full sm:w-96">
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="🔍 Buscar por nombre, código, NIT o rector..."
                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <button wire:click="$set('filterStatus', 'all')"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $filterStatus === 'all' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    Todas ({{ $totalInstitutions }})
                </button>
                <button wire:click="$set('filterStatus', 'active')"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $filterStatus === 'active' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                    ✅ Activas ({{ $activeCount }})
                </button>
                <button wire:click="$set('filterStatus', 'cut')"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $filterStatus === 'cut' ? 'bg-red-600 text-white' : 'bg-red-50 text-red-700 hover:bg-red-100' }}">
                    🔒 Cortadas / Vencidas ({{ $cutCount }})
                </button>
            </div>
        </div>

        <!-- Tabla de Instituciones -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500 tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Institución / Contacto</th>
                            <th class="px-5 py-3.5 text-left">Comunidad & Datos</th>
                            <th class="px-5 py-3.5 text-left">Mensualidad</th>
                            <th class="px-5 py-3.5 text-left">Vigencia (Inicio → Fin)</th>
                            <th class="px-5 py-3.5 text-left">Estado del Servicio</th>
                            <th class="px-5 py-3.5 text-right">Control & Pagos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($institutions as $inst)
                            @php
                                $status = $inst->serviceStatus();
                                $days = $inst->daysRemaining();
                                $managers = $inst->users->filter(fn($u) => $u->hasRole('manager'));
                            @endphp
                            <tr class="hover:bg-gray-50/80 transition {{ in_array($status, ['suspended', 'expired']) ? 'bg-red-50/30' : '' }}">
                                <td class="px-5 py-4">
                                    <div class="flex items-start gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700 font-extrabold flex items-center justify-center shrink-0 text-xs">
                                            {{ Str::limit($inst->code, 4, '') }}
                                        </div>
                                        <div>
                                            <div class="font-extrabold text-gray-900 text-base flex items-center gap-2">
                                                {{ $inst->name }}
                                                <span class="px-2 py-0.5 text-[11px] font-bold bg-gray-100 text-gray-600 rounded-md">
                                                    {{ $inst->code }}
                                                </span>
                                            </div>
                                            <div class="text-xs text-gray-500 mt-0.5">
                                                {{ $types[$inst->type] ?? ucfirst($inst->type) }}
                                                @if($inst->nit_tax_id) • NIT: {{ $inst->nit_tax_id }} @endif
                                            </div>
                                            <div class="text-xs text-gray-600 mt-1">
                                                👤 {{ $inst->contact_name ?? 'Sin representante' }}
                                                @if($inst->phone) • 📞 {{ $inst->phone }} @endif
                                            </div>
                                            @if($managers->isNotEmpty())
                                                <div class="mt-1 flex flex-wrap gap-1">
                                                    @foreach($managers as $mgr)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                            🔑 Admin: {{ $mgr->email }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    @php
                                        $storageStats = \App\Support\InstitutionStorageManager::getStorageStats($inst);
                                        $instLimit = (int) ($inst->max_users ?: 100);
                                        $atLimit = $inst->users_count >= $instLimit;
                                    @endphp
                                    <div class="flex flex-col gap-1 text-xs">
                                        <span class="font-extrabold {{ $atLimit ? 'text-red-600' : 'text-gray-800' }}">
                                            👥 {{ $inst->users_count }} / {{ $instLimit }} Usuarios activos
                                            @if($atLimit)
                                                <span class="ml-1 rounded bg-red-100 text-red-700 px-1.5 py-0.5 text-[10px]">Límite</span>
                                            @endif
                                        </span>
                                        <span class="font-semibold text-indigo-700">📚 {{ $inst->courses_count }} Cursos</span>
                                        <span class="font-semibold text-purple-700">🗂️ {{ $inst->categories_count }} Categorías</span>
                                        <span class="inline-flex items-center gap-1 font-bold text-slate-600 mt-0.5" title="Carpeta aislada: {{ $storageStats['path'] }}">
                                            💾 {{ $storageStats['human'] }} ({{ $storageStats['files'] }} arch.)
                                        </span>
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="font-extrabold text-gray-900 text-base">
                                        ${{ number_format($inst->monthly_fee, 0, ',', '.') }}
                                    </div>
                                    <span class="text-[11px] font-bold text-indigo-600 block">{{ $inst->plan?->name ?? 'Plan Personalizado' }}</span>
                                    <span class="text-[11px] text-gray-400">Hasta {{ (int) ($inst->max_users ?: 100) }} usuarios/mes</span>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="text-xs space-y-1">
                                        <div>
                                            <span class="text-gray-400 font-semibold">Inicio:</span>
                                            <span class="font-bold text-gray-800">
                                                {{ $inst->subscription_start ? $inst->subscription_start->format('d/m/Y') : '—' }}
                                            </span>
                                        </div>
                                        <div>
                                            <span class="text-gray-400 font-semibold">Fin / Corte:</span>
                                            <span class="font-extrabold {{ $days !== null && $days < 0 ? 'text-red-600' : 'text-gray-900' }}">
                                                {{ $inst->subscription_end ? $inst->subscription_end->format('d/m/Y') : '—' }}
                                            </span>
                                        </div>
                                        @if($days !== null)
                                            @if($days < 0)
                                                <span class="inline-block text-[11px] font-bold text-red-600">
                                                    Venció hace {{ abs($days) }} día(s)
                                                </span>
                                            @elseif($days === 0)
                                                <span class="inline-block text-[11px] font-bold text-amber-600">
                                                    Vence hoy
                                                </span>
                                            @else
                                                <span class="inline-block text-[11px] font-semibold text-emerald-700">
                                                    Quedan {{ $days }} día(s)
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    @if($status === 'active')
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800">
                                            ● ACTIVO (Al día)
                                        </span>
                                    @elseif($status === 'expiring_soon')
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800">
                                            ⏳ PRÓXIMO A VENCER
                                        </span>
                                    @elseif($status === 'expired')
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-red-100 text-red-800">
                                            🔒 CORTADO (Fecha Vencida)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-red-100 text-red-800">
                                            🔒 CORTADO (Sin Pago)
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <button wire:click="openPaymentModal({{ $inst->id }})"
                                            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition"
                                            title="Registrar pago mensual y renovar fechas">
                                            💳 Registrar Pago
                                        </button>

                                        @if($inst->is_active)
                                            <button wire:click="toggleServiceStatus({{ $inst->id }})"
                                                class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg text-xs font-bold transition"
                                                title="Cortar el servicio inmediatamente">
                                                ✂️ Cortar Servicio
                                            </button>
                                        @else
                                            <button wire:click="toggleServiceStatus({{ $inst->id }})"
                                                class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition"
                                                title="Reactivar el servicio de la institución">
                                                ✅ Reactivar
                                            </button>
                                        @endif

                                        <button wire:click="openHistoryModal({{ $inst->id }})"
                                            class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 rounded-lg text-xs font-extrabold transition"
                                            title="Ver historial de pagos y administradores">
                                            📋 Historial de Pagos ({{ $inst->payments->count() }})
                                        </button>

                                        <button wire:click="openEditModal({{ $inst->id }})"
                                            class="px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-bold transition"
                                            title="Editar datos y fechas de la institución">
                                            ✏️ Editar
                                        </button>

                                        <button wire:click="exportInstitutionData({{ $inst->id }})"
                                            wire:loading.attr="disabled"
                                            class="px-2.5 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 rounded-lg text-xs font-extrabold transition"
                                            title="Descargar ZIP completo de entrega (datos JSON, CSV de usuarios/notas + logos, banners, videos e imágenes)">
                                            📦 Exportar ZIP
                                        </button>

                                        <button wire:click="openDeleteModal({{ $inst->id }})"
                                            class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-bold transition"
                                            title="Dar de baja / eliminar institución y su almacenamiento">
                                            🗑️ Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                    No se encontraron instituciones registradas. Haz clic en <strong>"➕ Nueva Institución Cliente"</strong> para registrar un colegio, escuela o universidad.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($institutions->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $institutions->links() }}
                </div>
            @endif
        </div>

        <!-- ===============================================================
             MODAL 1: CREAR / EDITAR INSTITUCIÓN Y SU CUENTA ADMINISTRADORA
        ================================================================ -->
        @if($showInstitutionModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 max-w-3xl w-full overflow-hidden my-8">
                    <div class="bg-indigo-900 px-6 py-4 text-white flex justify-between items-center">
                        <h3 class="text-lg font-extrabold">
                            {{ $editingId ? '✏️ Editar Institución y Vigencia' : '🏢 Registrar Nueva Institución Cliente' }}
                        </h3>
                        <button wire:click="$set('showInstitutionModal', false)" class="text-indigo-200 hover:text-white text-xl font-bold">&times;</button>
                    </div>

                    <form wire:submit.prevent="saveInstitution" class="p-6 space-y-5 max-h-[82vh] overflow-y-auto">
                        <!-- Datos Básicos -->
                        <div>
                            <h4 class="text-xs font-extrabold uppercase tracking-wider text-indigo-700 mb-3 border-b pb-1">
                                1. Datos Básicos de la Institución
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Nombre de la Institución *</label>
                                    <input type="text" wire:model.live="name" placeholder="Ej: Colegio San José / Universidad del Norte"
                                        class="w-full rounded-xl border-gray-300 text-sm">
                                    @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Código / Siglas *</label>
                                    <input type="text" wire:model="code" placeholder="Ej: COL-SANJOSE"
                                        class="w-full rounded-xl border-gray-300 text-sm uppercase">
                                    @error('code') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Tipo de Institución *</label>
                                    <select wire:model="type" class="w-full rounded-xl border-gray-300 text-sm">
                                        @foreach($types as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">NIT / RUC / ID Tributario</label>
                                    <input type="text" wire:model="nit_tax_id" placeholder="Ej: 900.123.456-7"
                                        class="w-full rounded-xl border-gray-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Rector / Contacto Principal</label>
                                    <input type="text" wire:model="contact_name" placeholder="Ej: Dr. Carlos Mendoza"
                                        class="w-full rounded-xl border-gray-300 text-sm">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Correo Institucional</label>
                                    <input type="email" wire:model="email" placeholder="rectoria@colegio.edu.co"
                                        class="w-full rounded-xl border-gray-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Teléfono / WhatsApp</label>
                                    <input type="text" wire:model="phone" placeholder="+57 300 123 4567"
                                        class="w-full rounded-xl border-gray-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Ciudad / Dirección</label>
                                    <input type="text" wire:model="address" placeholder="Calle 45 # 12-34, Bogotá"
                                        class="w-full rounded-xl border-gray-300 text-sm">
                                </div>
                            </div>
                        </div>

                        <!-- Control de Mensualidad, Fechas y Estado del Servicio -->
                        <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                            <h4 class="text-xs font-extrabold uppercase tracking-wider text-indigo-700 mb-3">
                                2. Plan por Usuarios Activos, Mensualidad, Fechas y Estado de Corte
                            </h4>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-bold text-indigo-900 mb-1">💼 Plan Mensual (Usuarios Activos)</label>
                                    <select wire:model.live="subscription_plan_id" class="w-full rounded-xl border-indigo-300 bg-white text-sm font-bold text-indigo-950">
                                        <option value="">— Personalizado —</option>
                                        @foreach($plans as $pl)
                                            <option value="{{ $pl->id }}">
                                                {{ $pl->name }} — {{ $pl->max_users }} usuarios (${{ number_format($pl->monthly_price, 0, ',', '.') }}/mes)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">👥 Límite Máximo de Usuarios Activos *</label>
                                    <input type="number" min="1" wire:model="max_users"
                                        class="w-full rounded-xl border-gray-300 text-sm font-extrabold text-indigo-900">
                                    @error('max_users') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Valor Mensualidad ($) *</label>
                                    <input type="number" step="0.01" wire:model="monthly_fee"
                                        class="w-full rounded-xl border-gray-300 text-sm font-bold">
                                    @error('monthly_fee') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Fecha Inicio Periodo *</label>
                                    <input type="date" wire:model="subscription_start"
                                        class="w-full rounded-xl border-gray-300 text-sm">
                                    @error('subscription_start') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Fecha Fin / Corte *</label>
                                    <input type="date" wire:model="subscription_end"
                                        class="w-full rounded-xl border-gray-300 text-sm">
                                    @error('subscription_end') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="mt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="is_active" class="rounded text-emerald-600 focus:ring-emerald-500 h-5 w-5">
                                    <span class="text-sm font-bold text-gray-800">
                                        Servicio Activo (Desmarca esta casilla para cortar el acceso inmediatamente)
                                    </span>
                                </label>
                            </div>

                            <div class="mt-3">
                                <label class="block text-xs font-bold text-gray-700 mb-1">Observaciones de Facturación / Motivo de Corte</label>
                                <input type="text" wire:model="status_notes" placeholder="Ej: Plan Mensual Pro - Corte automático el día de vencimiento si no reporta pago."
                                    class="w-full rounded-xl border-gray-300 text-sm">
                            </div>
                        </div>

                        <!-- Cuenta Administradora para la Institución (Solo al crear) -->
                        @if(!$editingId)
                            <div class="bg-indigo-50/70 p-4 rounded-xl border border-indigo-200">
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">
                                        3. Credenciales de Acceso para la Institución (Administrador Institucional)
                                    </h4>
                                    <label class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-800 cursor-pointer">
                                        <input type="checkbox" wire:model.live="createAdminUser" class="rounded text-indigo-600">
                                        Crear usuario administrador ahora
                                    </label>
                                </div>
                                <p class="text-xs text-indigo-700 mb-3">
                                    Con esta cuenta la institución podrá ingresar y gestionar <strong>únicamente</strong> sus propios Usuarios, Estudiantes, Categorías, Cursos y Exámenes.
                                </p>

                                @if($createAdminUser)
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">Nombre del Admin Institucional *</label>
                                            <input type="text" wire:model="adminName" placeholder="Ej: Coordinación San José"
                                                class="w-full rounded-xl border-gray-300 text-sm">
                                            @error('adminName') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">Correo de Acceso (Login) *</label>
                                            <input type="email" wire:model="adminEmail" placeholder="admin@sanjose.edu.co"
                                                class="w-full rounded-xl border-gray-300 text-sm">
                                            @error('adminEmail') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">Contraseña Inicial *</label>
                                            <input type="password" wire:model="adminPassword"
                                                class="w-full rounded-xl border-gray-300 text-sm font-mono">
                                            @error('adminPassword') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="flex justify-end gap-3 pt-3 border-t">
                            <button type="button" wire:click="$set('showInstitutionModal', false)"
                                class="px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 text-sm font-bold hover:bg-gray-50">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-md">
                                💾 Guardar Institución
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- ===============================================================
             MODAL 2: REGISTRAR PAGO MENSUAL Y RENOVAR FECHAS DE SERVICIO
        ================================================================ -->
        @if($showPaymentModal && $selectedInstitution)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
                <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 max-w-lg w-full overflow-hidden">
                    <div class="bg-emerald-700 px-6 py-4 text-white flex justify-between items-center">
                        <div>
                            <h3 class="text-lg font-extrabold">💳 Registrar Pago Mensual</h3>
                            <p class="text-xs text-emerald-100">{{ $selectedInstitution->name }} ({{ $selectedInstitution->code }})</p>
                        </div>
                        <button wire:click="$set('showPaymentModal', false)" class="text-emerald-100 hover:text-white text-xl font-bold">&times;</button>
                    </div>

                    <form wire:submit.prevent="savePayment" class="p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Valor Pagado ($) *</label>
                                <input type="number" step="0.01" wire:model="paymentAmount"
                                    class="w-full rounded-xl border-gray-300 text-sm font-bold text-emerald-800">
                                @error('paymentAmount') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Fecha de Pago *</label>
                                <input type="date" wire:model="paymentDate"
                                    class="w-full rounded-xl border-gray-300 text-sm">
                                @error('paymentDate') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Nueva Fecha Inicio *</label>
                                <input type="date" wire:model="periodStart"
                                    class="w-full rounded-xl border-gray-300 text-sm">
                                @error('periodStart') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Nueva Fecha Fin / Vencimiento *</label>
                                <input type="date" wire:model="periodEnd"
                                    class="w-full rounded-xl border-gray-300 text-sm font-bold">
                                @error('periodEnd') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Método de Pago</label>
                                <select wire:model="paymentMethod" class="w-full rounded-xl border-gray-300 text-sm">
                                    <option value="transferencia">🏦 Transferencia Bancaria</option>
                                    <option value="pse_nequi">📱 PSE / Nequi / Daviplata</option>
                                    <option value="tarjeta">💳 Tarjeta de Crédito / Débito</option>
                                    <option value="efectivo">💵 Efectivo</option>
                                    <option value="otro">📄 Otro</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Referencia / Comprobante</label>
                                <input type="text" wire:model="paymentReference"
                                    class="w-full rounded-xl border-gray-300 text-sm font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Notas del Pago</label>
                            <input type="text" wire:model="paymentNotes"
                                class="w-full rounded-xl border-gray-300 text-sm">
                        </div>

                        <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-xs text-emerald-900">
                            ✅ Al guardar este pago, el servicio de <strong>{{ $selectedInstitution->name }}</strong> quedará <strong>ACTIVO</strong> automáticamente hasta el <strong>{{ date('d/m/Y', strtotime($periodEnd ?: now())) }}</strong>.
                        </div>

                        <div class="flex justify-end gap-3 pt-2 border-t">
                            <button type="button" wire:click="$set('showPaymentModal', false)"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-bold">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow">
                                ✅ Confirmar Pago y Activar Servicio
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- ===============================================================
             MODAL 3: HISTORIAL DE PAGOS Y CUENTAS ADMINISTRADORAS
        ================================================================ -->
        @if($showHistoryModal && $historyInstitution)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto">
                <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 max-w-3xl w-full overflow-hidden my-8">
                    <div class="bg-slate-900 px-6 py-4 text-white flex justify-between items-center">
                        <div>
                            <h3 class="text-lg font-extrabold">📋 Historial de Pagos y Accesos — {{ $historyInstitution->name }}</h3>
                            <p class="text-xs text-slate-300">Código: {{ $historyInstitution->code }} • Mensualidad: ${{ number_format($historyInstitution->monthly_fee, 0, ',', '.') }}</p>
                        </div>
                        <button wire:click="$set('showHistoryModal', false)" class="text-slate-300 hover:text-white text-xl font-bold">&times;</button>
                    </div>

                    <div class="p-6 space-y-6 max-h-[80vh] overflow-y-auto">
                        <!-- Administradores de la Institución -->
                        <div class="bg-indigo-50/70 p-4 rounded-xl border border-indigo-200">
                            <h4 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900 mb-2">
                                🔑 Cuentas Administradoras de la Institución (Rol Gestor / Rectoría)
                            </h4>
                            <div class="space-y-2 mb-4">
                                @forelse($historyInstitution->users->filter(fn($u) => $u->hasRole('manager')) as $mgr)
                                    <div class="flex items-center justify-between bg-white px-3 py-2 rounded-lg border border-indigo-100 text-xs">
                                        <div>
                                            <span class="font-bold text-gray-900">{{ $mgr->name }}</span>
                                            <span class="text-indigo-700 font-mono ml-2">{{ $mgr->email }}</span>
                                        </div>
                                        <span class="px-2 py-0.5 bg-indigo-100 text-indigo-800 rounded font-bold">Gestor Institucional</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-500 italic">Esta institución aún no tiene un usuario administrador asignado.</p>
                                @endforelse
                            </div>

                            <form wire:submit.prevent="createInstitutionManager" class="grid grid-cols-1 sm:grid-cols-4 gap-2 pt-2 border-t border-indigo-200">
                                <input type="text" wire:model="newManagerName" placeholder="Nombre completo"
                                    class="rounded-lg border-gray-300 text-xs">
                                <input type="email" wire:model="newManagerEmail" placeholder="correo@institucion.edu"
                                    class="rounded-lg border-gray-300 text-xs">
                                <input type="password" wire:model="newManagerPassword" placeholder="Contraseña"
                                    class="rounded-lg border-gray-300 text-xs font-mono">
                                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg">
                                    ➕ Crear Admin
                                </button>
                            </form>
                            @error('newManagerEmail') <span class="text-xs text-red-600 block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <!-- Tabla de Pagos Realizados -->
                        <div>
                            <h4 class="text-xs font-extrabold uppercase tracking-wider text-gray-600 mb-3">
                                💳 Historial de Pagos Mensuales Registrados
                            </h4>
                            <div class="border rounded-xl overflow-hidden">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 font-bold text-gray-600 uppercase">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left">Fecha Pago</th>
                                            <th class="px-4 py-2.5 text-left">Periodo Cubierto</th>
                                            <th class="px-4 py-2.5 text-left">Monto</th>
                                            <th class="px-4 py-2.5 text-left">Método / Ref</th>
                                            <th class="px-4 py-2.5 text-left">Notas</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @forelse($historyInstitution->payments as $pay)
                                            <tr>
                                                <td class="px-4 py-2.5 font-semibold text-gray-800">{{ $pay->payment_date->format('d/m/Y') }}</td>
                                                <td class="px-4 py-2.5 text-gray-700">
                                                    {{ $pay->period_start->format('d/m/Y') }} → <strong>{{ $pay->period_end->format('d/m/Y') }}</strong>
                                                </td>
                                                <td class="px-4 py-2.5 font-extrabold text-emerald-700">${{ number_format($pay->amount, 0, ',', '.') }}</td>
                                                <td class="px-4 py-2.5 text-gray-600">
                                                    {{ strtoupper($pay->payment_method) }}
                                                    @if($pay->reference) <span class="font-mono text-[11px] text-gray-500">({{ $pay->reference }})</span> @endif
                                                </td>
                                                <td class="px-4 py-2.5 text-gray-500">{{ $pay->notes }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-4 py-6 text-center text-gray-400">Sin pagos registrados.</td>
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

        <!-- ===============================================================
             MODAL 4: ELIMINACIÓN SEGURA Y ESTÉTICA DE INSTITUCIÓN (CON RESPALDO ZIP)
        ================================================================ -->
        @if($showDeleteModal && $deletingInstitution)
            @php
                $delStorage = \App\Support\InstitutionStorageManager::getStorageStats($deletingInstitution);
            @endphp
            <div class="fixed inset-0 flex items-center justify-center bg-slate-950/75 backdrop-blur-sm p-4 overflow-y-auto" style="z-index: 9999;">
                <div class="bg-white rounded-3xl shadow-2xl border border-rose-200 max-w-lg w-full overflow-hidden">
                    <!-- Cabecera visual de advertencia -->
                    <div class="bg-gradient-to-r from-rose-600 to-red-700 px-6 py-5 text-white flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl shrink-0 shadow-inner">
                            ⚠️
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-lg font-extrabold tracking-tight">Eliminar Institución Cliente</h3>
                            <p class="text-xs text-rose-100 truncate">
                                {{ $deletingInstitution->name }} ({{ $deletingInstitution->code }})
                            </p>
                        </div>
                        <button type="button" wire:click="$set('showDeleteModal', false)"
                            class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center font-bold transition">
                            ✕
                        </button>
                    </div>

                    <div class="p-6 space-y-5">
                        <!-- Paso recomendado: Descargar ZIP antes de borrar -->
                        <div class="rounded-2xl bg-sky-50 border border-sky-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="text-xs text-sky-900">
                                <div class="font-extrabold text-sm">📦 ¿Entregar datos antes de retirar?</div>
                                <p class="mt-0.5 text-sky-800">
                                    Descarga el respaldo ZIP con usuarios, calificaciones, cursos, logos, banners, videos e imágenes.
                                </p>
                            </div>
                            <button type="button" wire:click="exportInstitutionData({{ $deletingInstitution->id }})"
                                class="px-3.5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-extrabold shadow shrink-0 transition">
                                ⬇️ Descargar ZIP
                            </button>
                        </div>

                        <!-- Resumen de impacto -->
                        <div class="grid grid-cols-3 gap-2.5 text-center">
                            <div class="rounded-xl bg-rose-50/70 border border-rose-100 p-3">
                                <div class="text-lg font-extrabold text-rose-700">{{ $deletingInstitution->users_count }}</div>
                                <div class="text-[11px] font-bold text-rose-600">Usuarios</div>
                            </div>
                            <div class="rounded-xl bg-rose-50/70 border border-rose-100 p-3">
                                <div class="text-lg font-extrabold text-rose-700">{{ $deletingInstitution->courses_count }}</div>
                                <div class="text-[11px] font-bold text-rose-600">Cursos</div>
                            </div>
                            <div class="rounded-xl bg-rose-50/70 border border-rose-100 p-3">
                                <div class="text-lg font-extrabold text-rose-700">{{ $delStorage['human'] }}</div>
                                <div class="text-[11px] font-bold text-rose-600">{{ $delStorage['files'] }} Archivos</div>
                            </div>
                        </div>

                        <label class="flex items-start gap-2.5 p-3 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer text-xs text-gray-700">
                            <input type="checkbox" wire:model="deletePhysicalFiles" class="mt-0.5 rounded text-rose-600 focus:ring-rose-500">
                            <span>
                                <strong>Eliminar también la carpeta física de almacenamiento</strong>
                                <span class="block font-mono text-[11px] text-gray-500 mt-0.5">{{ $delStorage['path'] }}</span>
                            </span>
                        </label>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5">
                                Para confirmar, escribe el código institucional <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 font-mono">{{ $deletingInstitution->code }}</span>:
                            </label>
                            <input type="text" wire:model="deleteConfirmCode"
                                placeholder="Escribe {{ $deletingInstitution->code }}"
                                class="w-full rounded-xl border-gray-300 text-sm font-mono uppercase focus:border-rose-500 focus:ring-rose-500">
                            @error('deleteConfirmCode')
                                <span class="mt-1 block text-xs font-bold text-rose-600">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                            <button type="button" wire:click="$set('showDeleteModal', false)"
                                class="px-4 py-2.5 rounded-xl border border-gray-300 bg-white text-gray-700 text-xs font-bold hover:bg-gray-50 transition">
                                Cancelar
                            </button>
                            <button type="button" wire:click="confirmDeleteInstitution"
                                class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-lg shadow-rose-600/25 transition">
                                🗑️ Confirmar Eliminación Definitiva
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- ========================================================================= -->
        <!-- MODAL GESTIÓN DE PLANES Y PRECIOS MENSUALES POR USUARIOS ACTIVOS          -->
        <!-- ========================================================================= -->
        <!-- ========================================================================= -->
        <!-- MODAL HISTORIAL GLOBAL DE PAGOS DE TODAS LAS INSTITUCIONES                -->
        <!-- ========================================================================= -->
        @if($showAllPaymentsModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/70 backdrop-blur-sm p-4 overflow-y-auto">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl max-h-[90vh] overflow-y-auto border border-gray-200 my-8">
                    <div class="bg-gradient-to-r from-slate-900 via-indigo-900 to-emerald-900 px-6 py-4 flex justify-between items-center text-white">
                        <div>
                            <h3 class="text-lg font-extrabold">📊 Historial Global de Pagos Mensuales</h3>
                            <p class="text-xs text-indigo-200">Registro consolidado de pagos de todas las instituciones clientes.</p>
                        </div>
                        <button type="button" wire:click="$set('showAllPaymentsModal', false)" class="text-slate-300 hover:text-white text-xl font-bold">&times;</button>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <input type="text" wire:model.live.debounce.300ms="paymentSearch"
                                placeholder="Buscar por institución, código, método o referencia..."
                                class="w-full sm:w-96 rounded-xl border-gray-300 text-xs">
                            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2 text-xs font-extrabold text-emerald-900">
                                💰 Total mostrado: ${{ number_format($allPayments->sum('amount'), 0, ',', '.') }} ({{ $allPayments->count() }} pago(s))
                            </div>
                        </div>

                        <div class="rounded-xl border border-gray-200 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="bg-gray-50 text-gray-600 uppercase text-[11px] font-extrabold">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Fecha Pago</th>
                                        <th class="px-4 py-3 text-left">Institución</th>
                                        <th class="px-4 py-3 text-left">Periodo Cubierto</th>
                                        <th class="px-4 py-3 text-right">Monto</th>
                                        <th class="px-4 py-3 text-left">Método / Referencia</th>
                                        <th class="px-4 py-3 text-left">Observaciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($allPayments as $p)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 font-bold text-gray-900 whitespace-nowrap">{{ $p->payment_date?->format('d/m/Y') }}</td>
                                            <td class="px-4 py-3">
                                                <div class="font-extrabold text-indigo-900">{{ $p->institution?->name ?? '—' }}</div>
                                                <div class="text-[10px] font-mono text-gray-400">{{ $p->institution?->code }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">
                                                {{ $p->period_start?->format('d/m/Y') }} → <strong>{{ $p->period_end?->format('d/m/Y') }}</strong>
                                            </td>
                                            <td class="px-4 py-3 text-right font-extrabold text-emerald-700 whitespace-nowrap">
                                                ${{ number_format((float) $p->amount, 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <span class="font-bold uppercase">{{ $p->payment_method }}</span>
                                                @if($p->reference)
                                                    <span class="block font-mono text-[10px] text-gray-500">{{ $p->reference }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-gray-500">{{ $p->notes }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-4 py-8 text-center text-gray-400">No hay pagos registrados todavía.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if($showPlansModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/70 backdrop-blur-sm p-4 overflow-y-auto">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto border border-gray-200 my-8">
                    <div class="bg-gradient-to-r from-indigo-900 to-slate-900 px-6 py-4 flex justify-between items-center text-white">
                        <div>
                            <h3 class="text-lg font-extrabold">💼 Planes y Precios Mensuales por Usuarios Activos</h3>
                            <p class="text-xs text-indigo-200">Crea, edita o elimina los planes disponibles para asignar a cada institución.</p>
                        </div>
                        <button type="button" wire:click="$set('showPlansModal', false)" class="text-slate-300 hover:text-white text-xl font-bold">&times;</button>
                    </div>

                    <div class="p-6 space-y-5">
                        <!-- Formulario Crear / Editar Plan -->
                        <form wire:submit.prevent="savePlan" class="rounded-xl bg-indigo-50/50 border border-indigo-200 p-4 space-y-3">
                            <div class="text-xs font-extrabold uppercase tracking-wider text-indigo-900">
                                {{ $editingPlanId ? '✏️ Editando Plan #' . $editingPlanId : '➕ Nuevo Plan Mensual' }}
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Nombre del Plan *</label>
                                    <input type="text" wire:model="planName" placeholder="Ej: Plan 200 Usuarios" class="w-full rounded-xl border-gray-300 text-sm">
                                    @error('planName') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Usuarios Activos Máx. *</label>
                                    <input type="number" min="1" wire:model="planMaxUsers" placeholder="100" class="w-full rounded-xl border-gray-300 text-sm font-bold">
                                    @error('planMaxUsers') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Valor Mensual ($) *</label>
                                    <input type="number" step="0.01" min="0" wire:model="planMonthlyPrice" placeholder="223000" class="w-full rounded-xl border-gray-300 text-sm font-bold">
                                    @error('planMonthlyPrice') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <div class="flex justify-end gap-2">
                                @if($editingPlanId)
                                    <button type="button" wire:click="$set('editingPlanId', null)" class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs font-bold text-gray-700">
                                        Cancelar
                                    </button>
                                @endif
                                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow">
                                    {{ $editingPlanId ? '💾 Actualizar Plan' : '➕ Guardar Plan' }}
                                </button>
                            </div>
                        </form>

                        <!-- Tabla de Planes Registrados -->
                        <div class="rounded-xl border border-gray-200 overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="bg-gray-50 text-gray-600 uppercase text-[11px] font-extrabold">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Plan</th>
                                        <th class="px-4 py-3 text-center">Usuarios Activos</th>
                                        <th class="px-4 py-3 text-right">Valor Mensual</th>
                                        <th class="px-4 py-3 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($plans as $pl)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 font-extrabold text-gray-900">{{ $pl->name }}</td>
                                            <td class="px-4 py-3 text-center">
                                                <span class="rounded-full bg-indigo-100 text-indigo-800 px-2.5 py-0.5 font-extrabold">
                                                    👥 Hasta {{ $pl->max_users }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-right font-extrabold text-emerald-700 text-sm">
                                                ${{ number_format($pl->monthly_price, 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3 text-right space-x-1.5">
                                                <button type="button" wire:click="editPlan({{ $pl->id }})"
                                                    class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-bold hover:bg-indigo-100">
                                                    ✏️ Editar
                                                </button>
                                                <button type="button" wire:click="deletePlan({{ $pl->id }})"
                                                    data-confirm="¿Eliminar el plan {{ $pl->name }}?"
                                                    class="px-2.5 py-1 rounded-lg bg-red-50 text-red-700 font-bold hover:bg-red-100">
                                                    🗑️
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-6 text-center text-gray-400">No hay planes registrados.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>

