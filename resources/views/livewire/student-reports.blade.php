<div class="space-y-6">
    <div class="rounded-2xl bg-gradient-to-r from-indigo-700 via-indigo-600 to-purple-700 p-6 text-white shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-0.5 text-xs font-bold">
                📄 {{ __('Centro de Documentos Académicos') }}
            </span>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight">
                {{ __('Reportes y Reconocimientos') }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-indigo-100 max-w-2xl">
                @if($isStaff)
                    {{ __('Consulta los resultados de exámenes finalizados y habilita la descarga del Certificado de Reconocimiento una vez felicitado el estudiante en público.') }}
                @else
                    {{ __('Descarga aquí tus reportes de exámenes finalizados y tus Certificados de Reconocimiento por Excelencia, incluso si el curso ya fue cerrado u ocultado.') }}
                @endif
            </p>
        </div>

        @if($isStaff)
            <div class="w-full sm:w-72">
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Buscar estudiante o examen...') }}"
                    class="w-full rounded-xl border-0 bg-white/95 px-4 py-2.5 text-xs font-semibold text-gray-900 shadow placeholder:text-gray-400 focus:ring-2 focus:ring-amber-300">
            </div>
        @endif
    </div>

    @if(session()->has('status'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-xs font-bold text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-xs">
                <thead class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-300 uppercase text-[11px] font-extrabold">
                    <tr>
                        @if($isStaff)
                            <th class="px-5 py-3.5 text-left">{{ __('Estudiante') }}</th>
                        @endif
                        <th class="px-5 py-3.5 text-left">{{ __('Examen / Curso') }}</th>
                        <th class="px-5 py-3.5 text-center">{{ __('Fecha') }}</th>
                        <th class="px-5 py-3.5 text-center">{{ __('Desempeño') }}</th>
                        <th class="px-5 py-3.5 text-right">{{ __('Descargas y Reconocimiento') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($attempts as $att)
                        @php
                            $quiz = $att->quiz;
                            $course = $quiz?->activity?->section?->course;
                            $maxPts = $att->maxPossiblePoints();
                            $pct = $att->scorePercentage();
                            $isExcellent = $att->isExcellentPerformance(90.0);
                            $showScore = $att->resolvedShowScore($isStaff);
                        @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                            @if($isStaff)
                                <td class="px-5 py-4">
                                    <div class="font-extrabold text-gray-900 dark:text-white">{{ $att->user?->name ?? '—' }}</div>
                                    <div class="text-[11px] text-gray-400 font-mono">{{ $att->user?->username ?? $att->user?->email }}</div>
                                </td>
                            @endif
                            <td class="px-5 py-4">
                                <div class="font-extrabold text-gray-900 dark:text-white text-sm">
                                    📝 {{ $att->resolvedQuizTitle() }}
                                </div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                    📚 {{ $att->resolvedCourseName() }}
                                    @if(!$course || !$course->is_published)
                                        <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-bold text-gray-500">{{ __('Curso cerrado') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                {{ ($att->finished_at ?? $att->updated_at)?->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($showScore)
                                    <div class="font-extrabold text-indigo-700 dark:text-indigo-300">
                                        {{ number_format((float) $att->total_score, 2) }} / {{ number_format($maxPts, 2) }} pts
                                    </div>
                                    <div class="text-[11px] font-bold {{ $isExcellent ? 'text-emerald-600' : 'text-gray-500' }}">
                                        {{ $pct }}%
                                    </div>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-bold text-gray-600">
                                        🔒 {{ __('Reservado') }}
                                    </span>
                                @endif

                                @if($isExcellent)
                                    <div class="mt-1">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 border border-amber-300 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-900">
                                            🏆 {{ __('Excelencia') }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    @if($isStaff)
                                        <a href="{{ route('admin.attempts.review', $att->id) }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 px-3.5 py-2 text-xs font-extrabold text-white shadow-sm transition">
                                            🔍 {{ __('Ver Respuestas') }}
                                        </a>
                                    @endif
                                    <a href="{{ route('student.reports.download', $att->id) }}" target="_blank"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-3.5 py-2 text-xs font-extrabold text-white shadow-sm transition">
                                        📥 {{ __('Descargar Reporte') }}
                                    </a>

                                    @if($isExcellent)
                                        @if($isStaff)
                                            <button type="button" wire:click="toggleRecognition({{ $att->id }})"
                                                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-extrabold border transition {{ $att->recognition_download_enabled ? 'bg-amber-400 text-slate-950 border-amber-500 hover:bg-amber-300' : 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100' }}">
                                                {{ $att->recognition_download_enabled ? '✅ ' . __('Reconocimiento Habilitado') : '🏆 ' . __('Habilitar Reconocimiento') }}
                                            </button>
                                            <a href="{{ route('student.reports.recognition', $att->id) }}" target="_blank"
                                                class="inline-flex items-center gap-1 rounded-xl border border-amber-300 bg-white hover:bg-amber-50 px-3 py-2 text-xs font-bold text-amber-900 transition">
                                                👁️ {{ __('Ver Certificado') }}
                                            </a>
                                        @else
                                            @if($att->recognition_download_enabled)
                                                <a href="{{ route('student.reports.recognition', $att->id) }}" target="_blank"
                                                    class="inline-flex items-center gap-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 px-3.5 py-2 text-xs font-extrabold text-slate-950 shadow-sm transition">
                                                    🏆 {{ __('Descargar Reconocimiento') }}
                                                </a>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-xl bg-amber-50 border border-amber-200 px-3 py-1.5 text-[11px] font-bold text-amber-900">
                                                    ⏳ {{ __('Reconocimiento pendiente de felicitación pública') }}
                                                </span>
                                            @endif
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isStaff ? 5 : 4 }}" class="px-6 py-12 text-center text-gray-400">
                                <div class="text-3xl mb-2">📄</div>
                                <div class="font-bold text-gray-600 dark:text-gray-300">{{ __('Aún no tienes reportes de exámenes finalizados.') }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attempts->hasPages())
            <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-700">
                {{ $attempts->links() }}
            </div>
        @endif
    </div>
</div>
