<x-app-layout>
    <div class="py-6">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Cabecera de Evaluación del Desempeño (Exclusiva Admin / Docente) --}}
            <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-indigo-900 to-purple-900 p-6 text-white shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-0.5 text-[11px] font-extrabold uppercase tracking-wider">
                        🔍 {{ __('Evaluación Detallada del Estudiante (Vista Administración)') }}
                    </span>
                    <h1 class="mt-2 text-2xl font-extrabold">{{ $attempt->user?->name ?? '—' }}</h1>
                    <p class="text-xs text-indigo-200 mt-0.5">
                        📝 {{ $attempt->resolvedQuizTitle() }} • 📚 {{ $attempt->resolvedCourseName() }}
                        • 🕒 {{ ($attempt->finished_at ?? $attempt->updated_at)?->format('d/m/Y h:i A') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('student.reports.download', $attempt->id) }}" target="_blank"
                        class="rounded-xl bg-emerald-500 hover:bg-emerald-400 px-4 py-2 text-xs font-extrabold text-white shadow">
                        📥 {{ __('Descargar Reporte') }}
                    </a>
                    <a href="{{ route('student.reports') }}"
                        class="rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 px-4 py-2 text-xs font-extrabold text-white">
                        ← {{ __('Volver a Reportes') }}
                    </a>
                </div>
            </div>

            {{-- Tarjetas Resumen de Desempeño --}}
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div class="rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-4 text-center shadow-sm">
                    <div class="text-[11px] font-bold uppercase text-gray-500">{{ __('Puntaje') }}</div>
                    <div class="mt-1 text-xl font-extrabold text-indigo-700 dark:text-indigo-300">
                        {{ number_format((float) $attempt->total_score, 2) }} / {{ number_format($maxPts, 2) }}
                    </div>
                </div>
                <div class="rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-4 text-center shadow-sm">
                    <div class="text-[11px] font-bold uppercase text-gray-500">{{ __('Porcentaje') }}</div>
                    <div class="mt-1 text-xl font-extrabold {{ $percentage >= 90 ? 'text-emerald-600' : ($percentage >= 60 ? 'text-indigo-600' : 'text-rose-600') }}">
                        {{ $percentage }}%
                    </div>
                </div>
                <div class="rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-4 text-center shadow-sm">
                    <div class="text-[11px] font-bold uppercase text-gray-500">{{ __('Aciertos') }}</div>
                    <div class="mt-1 text-xl font-extrabold text-emerald-700 dark:text-emerald-400">
                        {{ $correctCount }} / {{ $totalQuestions }}
                    </div>
                </div>
                <div class="rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-4 text-center shadow-sm">
                    <div class="text-[11px] font-bold uppercase text-gray-500">{{ __('Infracciones') }}</div>
                    <div class="mt-1 text-xl font-extrabold {{ ($attempt->expelled_count ?? 0) > 0 ? 'text-rose-600' : 'text-gray-700 dark:text-gray-300' }}">
                        {{ (int) ($attempt->expelled_count ?? 0) }}
                    </div>
                </div>
                <div class="rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-4 text-center shadow-sm">
                    <div class="text-[11px] font-bold uppercase text-gray-500">{{ __('Autorizaciones') }}</div>
                    <div class="mt-1 text-xl font-extrabold text-indigo-700 dark:text-indigo-300">
                        {{ (int) ($attempt->reauthorize_count ?? 0) }}
                    </div>
                </div>
            </div>

            {{-- Desglose Organizado Pregunta por Pregunta --}}
            <div class="space-y-4">
                <h2 class="text-base font-extrabold text-gray-900 dark:text-white">
                    📋 {{ __('Detalle de Preguntas y Respuestas del Estudiante') }}
                </h2>

                @forelse($answers as $idx => $ans)
                    @php
                        $q = $ans->question;
                        $rawResp = is_array($ans->student_response) ? ($ans->student_response['response'] ?? $ans->student_response) : $ans->student_response;
                        $formattedStudent = is_array($rawResp) ? json_encode($rawResp, JSON_UNESCAPED_UNICODE) : (string) $rawResp;

                        // Formatear respuesta legible para opción múltiple y emparejamiento
                        if ($q && in_array($q->type, ['multiple_choice', 'true_false'], true)) {
                            $choices = isset($q->options['choices']) ? $q->options['choices'] : ($q->options ?? []);
                            $map = collect($choices)->keyBy('id');
                            if (is_array($rawResp)) {
                                $formattedStudent = collect($rawResp)->map(fn($id) => $map->get($id)['text'] ?? $id)->join(', ');
                            } elseif ($map->has($rawResp)) {
                                $formattedStudent = ($map->get($rawResp)['text'] ?? '') ?: $rawResp;
                            }
                            $correctExpected = collect($choices)->filter(fn($c) => !empty($c['is_correct']))->map(fn($c) => $c['text'] ?: strtoupper($c['id'] ?? ''))->join(', ');
                        } elseif ($q && $q->type === 'short_answer') {
                            $correctExpected = collect($q->options['answers'] ?? [])->pluck('text')->join(' / ');
                        } elseif ($q && $q->type === 'numerical') {
                            $correctExpected = (string) ($q->options['answer'] ?? '') . (!empty($q->options['tolerance']) ? ' (±' . $q->options['tolerance'] . ')' : '');
                        } elseif ($q && $q->type === 'matching') {
                            $pairs = $q->options['pairs'] ?? [];
                            $correctExpected = collect($pairs)->map(fn($p) => ($p['stem'] ?? '') . ' → ' . ($p['answer'] ?? ''))->join(' | ');
                            if (is_array($rawResp)) {
                                $formattedStudent = collect($pairs)->values()->map(fn($p, $i) => ($p['stem'] ?? '#'.($i+1)) . ' → ' . ($rawResp[$i] ?? '—'))->join(' | ');
                            }
                        } elseif ($q && $q->type === 'cloze') {
                            $blanks = array_values(array_filter($q->parseClozeSegments(), fn($s) => !empty($s['is_blank'])));
                            $correctExpected = collect($blanks)->map(function ($b, $i) {
                                if ($b['sub_type'] === 'numerical') return '#' . ($i+1) . ': ' . $b['correct'];
                                $c = collect($b['choices'] ?? [])->firstWhere('is_correct', true);
                                return '#' . ($i+1) . ': ' . ($c['text'] ?? '—');
                            })->join(' | ');
                            if (is_array($rawResp)) {
                                $formattedStudent = collect($rawResp)->map(fn($v, $k) => '#' . ((int)$k + 1) . ': ' . $v)->join(' | ');
                            }
                        } else {
                            $correctExpected = '—';
                        }
                    @endphp
                    <div class="rounded-2xl border-2 p-5 bg-white dark:bg-gray-800 shadow-sm {{ $ans->is_correct ? 'border-emerald-300 dark:border-emerald-700' : 'border-rose-300 dark:border-rose-700' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-600 text-xs font-extrabold text-white">
                                    {{ $idx + 1 }}
                                </span>
                                <span class="rounded bg-gray-100 dark:bg-gray-700 px-2.5 py-0.5 text-xs font-bold text-gray-700 dark:text-gray-200">
                                    {{ $q?->type_icon ?? '📝' }} {{ $q?->type_label ?? __('Pregunta') }}
                                </span>
                                <span class="text-xs font-extrabold uppercase {{ $ans->is_correct ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $ans->is_correct ? '✅ ' . __('Correcta') : '❌ ' . __('Incorrecta / Parcial') }}
                                </span>
                            </div>
                            <span class="rounded-full bg-indigo-50 dark:bg-indigo-950/50 px-3 py-1 text-xs font-extrabold text-indigo-800 dark:text-indigo-200">
                                {{ number_format((float) $ans->score_awarded, 2) }} pts
                            </span>
                        </div>

                        @if($q)
                            <div class="mt-3 text-sm text-gray-900 dark:text-white rich-content">
                                {!! $q->question_text !!}
                            </div>
                        @endif

                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div class="rounded-xl p-3 border {{ $ans->is_correct ? 'bg-emerald-50/70 border-emerald-200 text-emerald-950' : 'bg-rose-50/70 border-rose-200 text-rose-950' }}">
                                <div class="font-extrabold uppercase text-[10px] opacity-75 mb-1">{{ __('Respuesta del Estudiante') }}</div>
                                <div class="font-bold break-words">{{ $formattedStudent !== '' ? $formattedStudent : '— (Sin respuesta)' }}</div>
                            </div>
                            <div class="rounded-xl p-3 border bg-indigo-50/70 border-indigo-200 text-indigo-950">
                                <div class="font-extrabold uppercase text-[10px] opacity-75 mb-1">{{ __('Respuesta Correcta Esperada') }}</div>
                                <div class="font-bold break-words">{{ $correctExpected }}</div>
                            </div>
                        </div>

                        @if(!empty($ans->feedback))
                            <div class="mt-2.5 text-xs font-semibold text-gray-600 dark:text-gray-300">
                                💬 {{ $ans->feedback }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-8 text-center text-sm text-gray-500">
                        {{ __('No hay respuestas detalladas almacenadas para este intento (es posible que el examen original haya sido eliminado).') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
