<x-app-layout>
    @php
        $user = auth()->user();
        $institution = $user?->institution;
        $isExpired = $institution && $institution->subscription_end && now()->startOfDay()->gt($institution->subscription_end);
    @endphp

    <div class="py-16">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-2xl shadow-xl border-2 border-red-200 overflow-hidden">
                <!-- Cabecera Roja de Corte de Servicio -->
                <div class="bg-gradient-to-r from-red-600 to-rose-700 px-8 py-6 text-white flex items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-white/15 flex items-center justify-center text-4xl shrink-0">
                        🔒
                    </div>
                    <div>
                        <span class="px-2.5 py-0.5 text-xs font-extrabold uppercase tracking-wider bg-red-900/50 rounded-full">
                            Servicio Suspendido Temporalmente
                        </span>
                        <h1 class="text-2xl font-extrabold mt-1">
                            Acceso a la Plataforma Cortado
                        </h1>
                        <p class="text-red-100 text-sm">
                            {{ $institution?->name ?? 'Institución Educativa' }} ({{ $institution?->code ?? 'SIN-CÓDIGO' }})
                        </p>
                    </div>
                </div>

                <!-- Cuerpo del aviso -->
                <div class="p-8 space-y-6">
                    <div class="bg-red-50 border-l-4 border-red-600 p-4 rounded-r-xl">
                        <h3 class="text-sm font-bold text-red-900">
                            @if($isExpired)
                                ⚠️ El periodo de suscripción mensual de tu institución ha vencido.
                            @else
                                ⚠️ El servicio de la institución se encuentra suspendido por falta de pago o corte administrativo.
                            @endif
                        </h3>
                        <p class="text-sm text-red-700 mt-1">
                            El acceso a cursos, exámenes, calificaciones y gestión de usuarios se restablecerá automáticamente tan pronto se registre la renovación del pago mensual con el administrador del software.
                        </p>
                    </div>

                    @if($institution)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-200 text-sm">
                            <div>
                                <span class="text-xs text-gray-500 uppercase font-bold block">Institución</span>
                                <span class="font-bold text-gray-900">{{ $institution->name }}</span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 uppercase font-bold block">Inicio Último Periodo</span>
                                <span class="font-semibold text-gray-800">
                                    {{ $institution->subscription_start ? $institution->subscription_start->format('d/m/Y') : 'No registrado' }}
                                </span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 uppercase font-bold block">Fecha de Corte / Fin</span>
                                <span class="font-extrabold text-red-600">
                                    {{ $institution->subscription_end ? $institution->subscription_end->format('d/m/Y') : 'Corte inmediato' }}
                                </span>
                            </div>
                        </div>

                        @if($institution->status_notes)
                            <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-900">
                                <span class="font-bold block mb-1">📋 Nota de Administración:</span>
                                {{ $institution->status_notes }}
                            </div>
                        @endif
                    @endif

                    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-gray-100">
                        <div class="text-xs text-gray-500">
                            Si eres el directivo o coordinador de la institución, comunícate con el proveedor del software para reportar el pago mensual.
                        </div>
                        <a href="{{ route('dashboard') }}" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow transition shrink-0">
                            🔄 Verificar Estado Nuevamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

