<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Cabecera Control de Pagos de Exámenes -->
        <div class="bg-gradient-to-r from-indigo-900 via-purple-900 to-slate-900 rounded-2xl p-6 text-white shadow-lg flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <span class="px-3 py-1 text-xs font-extrabold uppercase tracking-wider bg-amber-400 text-slate-950 rounded-full">
                    💳 Control de Exámenes de Pago
                </span>
                <h1 class="text-2xl font-extrabold mt-2">Habilitación y Pagos de Exámenes por Estudiante</h1>
                <p class="text-indigo-200 text-sm mt-0.5">
                    Configura qué exámenes tienen costo y controla qué estudiantes han realizado el pago para habilitar su acceso a la evaluación.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button wire:click="openPricingModal()"
                    class="px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white font-bold rounded-xl text-xs transition border border-white/20">
                    💲 Configurar Precio de Exámenes
                </button>
                <button wire:click="openPaymentModal"
                    class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-extrabold rounded-xl shadow-md text-xs transition">
                    ➕ Registrar Pago de Estudiante
                </button>
            </div>
        </div>

        @if (session()->has('status'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-xl shadow-sm font-medium text-sm">
                {{ session('status') }}
            </div>
        @endif

        <!-- Indicadores Rápidos -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Exámenes con Costo</span>
                <div class="text-3xl font-extrabold text-indigo-700 mt-1">{{ $paidExamsCount }}</div>
                <span class="text-xs text-gray-500 mt-1 block">Requieren pago previo del alumno</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-emerald-200 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Estudiantes Habilitados</span>
                <div class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $approvedCount }}</div>
                <span class="text-xs text-gray-500 mt-1 block">Con pago aprobado para presentar examen</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-amber-200 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-600">Pagos por Verificar</span>
                <div class="text-3xl font-extrabold text-amber-600 mt-1">{{ $pendingCount }}</div>
                <span class="text-xs text-gray-500 mt-1 block">Comprobantes enviados por estudiantes</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-indigo-200 shadow-sm">
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Total Recaudado en Exámenes</span>
                <div class="text-2xl font-extrabold text-gray-900 mt-1">${{ number_format($totalCollected, 0, ',', '.') }}</div>
                <span class="text-xs text-gray-500 mt-1 block">Pagos aprobados</span>
            </div>
        </div>

        <!-- Resumen de Exámenes de Pago Configurados -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-gray-500 mb-3">
                📝 Estado de Cobro de los Exámenes de la Institución
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @forelse($quizActivities as $act)
                    @php $q = $act->actable; @endphp
                    @if($q)
                        <div class="flex items-center justify-between p-3.5 rounded-xl border {{ $q->is_paid ? 'border-amber-300 bg-amber-50/40' : 'border-gray-200 bg-gray-50/40' }}">
                            <div class="min-w-0 pr-2">
                                <div class="font-bold text-gray-900 text-xs truncate">{{ $act->title }}</div>
                                <div class="text-[11px] text-gray-500 truncate">{{ $act->section?->course?->fullname }}</div>
                                @if($q->is_paid)
                                    <span class="inline-block mt-1 px-2 py-0.5 bg-amber-100 text-amber-900 rounded text-[11px] font-extrabold">
                                        💲 De Pago: ${{ number_format($q->price, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="inline-block mt-1 px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded text-[11px] font-bold">
                                        Libre / Gratuito
                                    </span>
                                @endif
                            </div>
                            <button wire:click="openPricingModal({{ $q->id }})"
                                class="px-2.5 py-1.5 bg-white hover:bg-gray-100 text-gray-700 border border-gray-300 rounded-lg text-xs font-bold shrink-0">
                                ⚙️ Precio
                            </button>
                        </div>
                    @endif
                @empty
                    <p class="text-xs text-gray-400 col-span-3">Aún no hay exámenes creados en los cursos.</p>
                @endforelse
            </div>
        </div>

        <!-- Filtros y Búsqueda -->
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-col sm:flex-row gap-3 justify-between items-center">
            <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="🔍 Buscar alumno, correo o referencia..."
                    class="rounded-xl border-gray-300 text-sm w-full sm:w-72">

                <select wire:model.live="filterQuizId" class="rounded-xl border-gray-300 text-sm">
                    <option value="">— Todos los Exámenes —</option>
                    @foreach($quizActivities as $act)
                        @if($act->actable)
                            <option value="{{ $act->actable_id }}">{{ $act->title }} ({{ $act->section?->course?->shortname }})</option>
                        @endif
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <button wire:click="$set('filterStatus', 'all')"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $filterStatus === 'all' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700' }}">
                    Todos
                </button>
                <button wire:click="$set('filterStatus', 'paid')"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $filterStatus === 'paid' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700' }}">
                    ✅ Pagados
                </button>
                <button wire:click="$set('filterStatus', 'pending')"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $filterStatus === 'pending' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-800' }}">
                    ⏳ Pendientes
                </button>
            </div>
        </div>

        <!-- Tabla de Pagos de Exámenes por Estudiante -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Estudiante</th>
                            <th class="px-5 py-3.5 text-left">Examen / Curso</th>
                            <th class="px-5 py-3.5 text-left">Valor Pagado</th>
                            <th class="px-5 py-3.5 text-left">Fecha / Comprobante</th>
                            <th class="px-5 py-3.5 text-left">Estado Acceso al Examen</th>
                            <th class="px-5 py-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($payments as $pay)
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-gray-900">{{ $pay->student?->name ?? 'Estudiante eliminado' }}</div>
                                    <div class="text-xs text-gray-500">{{ $pay->student?->email }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-bold text-indigo-900">{{ $pay->quiz?->activity?->title ?? 'Examen #' . $pay->quiz_id }}</div>
                                    <div class="text-xs text-gray-500">{{ $pay->quiz?->activity?->section?->course?->fullname }}</div>
                                </td>
                                <td class="px-5 py-4 font-extrabold text-gray-900">
                                    ${{ number_format($pay->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-xs">
                                    <div class="font-semibold text-gray-800">{{ $pay->payment_date?->format('d/m/Y') }}</div>
                                    <div class="text-gray-500 uppercase">{{ $pay->payment_method }} • <span class="font-mono">{{ $pay->reference }}</span></div>
                                    @if($pay->notes)
                                        <div class="text-gray-400 italic mt-0.5">{{ $pay->notes }}</div>
                                    @endif
                                    @if($pay->receipt_image)
                                        <div class="mt-2">
                                            <button type="button" wire:click="openReceiptModal({{ $pay->id }})"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-extrabold text-[11px] transition shadow-sm">
                                                🖼️ Ver Imagen del Pago
                                            </button>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if($pay->status === 'paid')
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800">
                                            ✅ PAGADO (Examen Habilitado)
                                        </span>
                                    @elseif($pay->status === 'pending')
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800">
                                            ⏳ PENDIENTE DE APROBAR
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold bg-red-100 text-red-800">
                                            🔒 ACCESO BLOQUEADO
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right space-x-1.5">
                                    @if($pay->status !== 'paid')
                                        <button wire:click="approvePayment({{ $pay->id }})"
                                            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition">
                                            ✅ Aprobar y Habilitar
                                        </button>
                                    @else
                                        <button wire:click="revokePayment({{ $pay->id }})"
                                            class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-lg text-xs font-bold transition">
                                            🔒 Bloquear Acceso
                                        </button>
                                    @endif

                                    <button wire:click="deletePayment({{ $pay->id }})"
                                        data-confirm="¿Eliminar este registro de pago?"
                                        class="px-2.5 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg text-xs font-bold transition">
                                        🗑️
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                    No hay pagos de exámenes registrados todavía. Haz clic en <strong>"➕ Registrar Pago de Estudiante"</strong> para habilitar a un alumno en un examen de pago.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($payments->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>

        <!-- ===============================================================
             MODAL 1: REGISTRAR PAGO DE EXAMEN A ESTUDIANTE
        ================================================================ -->
        @if($showPaymentModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
                <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 max-w-lg w-full overflow-hidden">
                    <div class="bg-indigo-900 px-6 py-4 text-white flex justify-between items-center">
                        <h3 class="text-lg font-extrabold">💳 Registrar Pago de Examen a Estudiante</h3>
                        <button wire:click="$set('showPaymentModal', false)" class="text-indigo-200 hover:text-white text-xl font-bold">&times;</button>
                    </div>

                    <form wire:submit.prevent="savePayment" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Seleccionar Examen *</label>
                            <select wire:model.live="selectedQuizId" class="w-full rounded-xl border-gray-300 text-sm" required>
                                <option value="">— Selecciona un examen —</option>
                                @foreach($quizActivities as $act)
                                    @if($act->actable)
                                        <option value="{{ $act->actable_id }}">
                                            {{ $act->title }} ({{ $act->section?->course?->shortname }})
                                            {{ $act->actable->is_paid ? ' - $' . number_format($act->actable->price, 0, ',', '.') : ' - Gratuito' }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            @error('selectedQuizId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Seleccionar Estudiante *</label>
                            <select wire:model="selectedStudentId" class="w-full rounded-xl border-gray-300 text-sm" required>
                                <option value="">— Selecciona un estudiante —</option>
                                @foreach($students as $stu)
                                    <option value="{{ $stu->id }}">{{ $stu->name }} ({{ $stu->email }})</option>
                                @endforeach
                            </select>
                            @error('selectedStudentId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Valor Pagado ($) *</label>
                                <input type="number" step="0.01" wire:model="amount"
                                    class="w-full rounded-xl border-gray-300 text-sm font-bold text-emerald-700">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Fecha de Pago *</label>
                                <input type="date" wire:model="paymentDate"
                                    class="w-full rounded-xl border-gray-300 text-sm">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Método de Pago</label>
                                <select wire:model="paymentMethod" class="w-full rounded-xl border-gray-300 text-sm">
                                    <option value="transferencia">🏦 Transferencia Bancaria</option>
                                    <option value="pse_nequi">📱 PSE / Nequi / Daviplata</option>
                                    <option value="efectivo">💵 Efectivo en Caja</option>
                                    <option value="tarjeta">💳 Tarjeta</option>
                                    <option value="consignacion">📄 Consignación</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Referencia / Recibo</label>
                                <input type="text" wire:model="reference"
                                    class="w-full rounded-xl border-gray-300 text-sm font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Estado del Permiso</label>
                            <select wire:model="status" class="w-full rounded-xl border-gray-300 text-sm font-bold">
                                <option value="paid">✅ Pagado y Habilitado Inmediatamente</option>
                                <option value="pending">⏳ Pendiente de Verificación (Aún no habilita el examen)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Observaciones</label>
                            <input type="text" wire:model="notes"
                                class="w-full rounded-xl border-gray-300 text-sm">
                        </div>

                        <div class="flex justify-end gap-3 pt-3 border-t">
                            <button type="button" wire:click="$set('showPaymentModal', false)"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-bold">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow">
                                💾 Guardar Pago y Habilitar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- ===============================================================
             MODAL 2: CONFIGURAR SI UN EXAMEN ES DE PAGO Y SU PRECIO
        ================================================================ -->
        @if($showPricingModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
                <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 max-w-md w-full overflow-hidden">
                    <div class="bg-amber-600 px-6 py-4 text-white flex justify-between items-center">
                        <h3 class="text-lg font-extrabold">💲 Configurar Costo del Examen</h3>
                        <button wire:click="$set('showPricingModal', false)" class="text-amber-100 hover:text-white text-xl font-bold">&times;</button>
                    </div>

                    <form wire:submit.prevent="saveQuizPricing" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Seleccionar Examen *</label>
                            <select wire:model.live="pricingQuizId" class="w-full rounded-xl border-gray-300 text-sm">
                                @foreach($quizActivities as $act)
                                    @if($act->actable)
                                        <option value="{{ $act->actable_id }}">{{ $act->title }} ({{ $act->section?->course?->shortname }})</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model.live="pricingIsPaid" class="rounded text-amber-600 h-5 w-5">
                                <span class="text-sm font-extrabold text-amber-950">
                                    Este examen requiere pago previo del estudiante
                                </span>
                            </label>
                            <p class="text-xs text-amber-800 mt-1">
                                Si está activo, ningún estudiante podrá iniciar el examen hasta que tenga un pago aprobado en el módulo de Control de Pagos.
                            </p>
                        </div>

                        @if($pricingIsPaid)
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Valor del Examen ($) *</label>
                                <input type="number" step="0.01" wire:model="pricingAmount"
                                    class="w-full rounded-xl border-gray-300 text-base font-extrabold text-gray-900">
                            </div>
                        @endif

                        <div class="flex justify-end gap-3 pt-3 border-t">
                            <button type="button" wire:click="$set('showPricingModal', false)"
                                class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm font-bold">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold shadow">
                                💾 Guardar Configuración
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- ===============================================================
             MODAL 3: VER IMAGEN DEL COMPROBANTE DE PAGO
        ================================================================ -->
        @if($showReceiptModal && $viewingPayment)
            <div class="fixed inset-0 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 overflow-y-auto" style="z-index: 9999;">
                <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 max-w-2xl w-full overflow-hidden my-8">
                    <div class="bg-indigo-900 px-6 py-4 text-white flex justify-between items-center">
                        <div>
                            <h3 class="text-lg font-extrabold">🖼️ Comprobante de Pago del Estudiante</h3>
                            <p class="text-xs text-indigo-200">
                                {{ $viewingPayment->student?->name }} • Ref: {{ $viewingPayment->reference }}
                            </p>
                        </div>
                        <button type="button" wire:click="$set('showReceiptModal', false)" class="text-indigo-200 hover:text-white text-2xl font-bold">&times;</button>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-gray-50 p-3.5 rounded-xl border border-gray-200 text-xs">
                            <div>
                                <span class="text-gray-400 font-bold uppercase block text-[10px]">Estudiante</span>
                                <span class="font-bold text-gray-900">{{ $viewingPayment->student?->name }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 font-bold uppercase block text-[10px]">Examen</span>
                                <span class="font-bold text-indigo-900">{{ $viewingPayment->quiz?->activity?->title }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 font-bold uppercase block text-[10px]">Valor / Método</span>
                                <span class="font-extrabold text-emerald-700">${{ number_format($viewingPayment->amount, 0, ',', '.') }} ({{ strtoupper($viewingPayment->payment_method) }})</span>
                            </div>
                        </div>

                        <div class="rounded-2xl border-2 border-gray-200 bg-slate-950/5 p-3 flex items-center justify-center max-h-[60vh] overflow-auto">
                            @if($viewingPayment->receipt_image)
                                <img src="{{ $viewingPayment->receipt_image }}"
                                    alt="Comprobante {{ $viewingPayment->reference }}"
                                    class="max-h-[55vh] w-auto object-contain rounded-xl shadow">
                            @else
                                <span class="text-xs text-gray-400 py-12">Sin imagen adjunta.</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t">
                            @if($viewingPayment->receipt_image)
                                <a href="{{ $viewingPayment->receipt_image }}" target="_blank"
                                    class="text-xs font-bold text-indigo-600 hover:underline">
                                    ↗ Abrir imagen en tamaño original
                                </a>
                            @else
                                <span></span>
                            @endif

                            <div class="flex items-center gap-2">
                                @if($viewingPayment->status !== 'paid')
                                    <button type="button"
                                        wire:click="approvePayment({{ $viewingPayment->id }}); $set('showReceiptModal', false)"
                                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow">
                                        ✅ Aprobar Pago y Habilitar Examen
                                    </button>
                                @endif
                                <button type="button" wire:click="$set('showReceiptModal', false)"
                                    class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-xs font-bold hover:bg-gray-50">
                                    Cerrar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>

