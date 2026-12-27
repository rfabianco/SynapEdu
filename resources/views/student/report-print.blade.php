<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Reporte de Examen') }} — {{ $quizTitle }}</title>
    <style>
        body { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border-radius: 18px; box-shadow: 0 12px 35px rgba(15,23,42,0.08); overflow: hidden; border: 1px solid #e2e8f0; }
        .header { background: linear-gradient(135deg, #0b2545 0%, #312e81 100%); color: #fff; padding: 28px 32px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .logo-box { background: #fff; padding: 8px 12px; border-radius: 12px; }
        .logo-box img { height: 48px; max-width: 160px; object-fit: contain; display: block; }
        .body { padding: 32px; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px; }
        .card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; }
        .label { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #64748b; font-weight: 700; }
        .value { font-size: 15px; font-weight: 800; color: #0f172a; margin-top: 4px; }
        .score-box { background: linear-gradient(135deg, #eef2ff 0%, #f5f3ff 100%); border: 2px solid #c7d2fe; border-radius: 16px; padding: 24px; text-align: center; margin-bottom: 24px; }
        .score-big { font-size: 40px; font-weight: 900; color: #312e81; }
        .badge-excellent { display: inline-block; margin-top: 12px; background: #fef3c7; border: 2px solid #f59e0b; color: #92400e; padding: 8px 16px; border-radius: 999px; font-weight: 800; font-size: 13px; }
        .footer { border-top: 1px solid #e2e8f0; padding: 18px 32px; display: flex; justify-content: space-between; font-size: 11px; color: #64748b; background: #f8fafc; }
        .actions { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 10px; }
        .btn { background: #4f46e5; color: #fff; border: 0; padding: 10px 18px; border-radius: 10px; font-weight: 800; font-size: 13px; cursor: pointer; text-decoration: none; }
        .btn-sec { background: #e2e8f0; color: #0f172a; }
        @media print {
            body { background: #fff; padding: 0; }
            .actions { display: none !important; }
            .sheet { box-shadow: none; border: 0; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" class="btn" onclick="window.print()">🖨️ {{ __('Descargar PDF / Imprimir Reporte') }}</button>
        <button type="button" class="btn btn-sec" onclick="window.close()">✕ {{ __('Cerrar') }}</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <div style="font-size:11px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; opacity:.85;">
                    {{ $institution?->name ?? config('app.name', 'SynapEdu') }}
                </div>
                <h1 style="margin:6px 0 0; font-size:22px; font-weight:900;">
                    📄 {{ __('Reporte Oficial de Evaluación') }}
                </h1>
            </div>
            @if($institution?->logo_path)
                <div class="logo-box">
                    <img src="{{ $institution->logo_path }}" alt="Logo">
                </div>
            @endif
        </div>

        <div class="body">
            <div class="grid">
                <div class="card">
                    <div class="label">{{ __('Estudiante') }}</div>
                    <div class="value">{{ $attempt->user?->name }}</div>
                </div>
                <div class="card">
                    <div class="label">{{ __('Usuario') }}</div>
                    <div class="value">{{ $attempt->user?->username ?? $attempt->user?->email }}</div>
                </div>
                <div class="card">
                    <div class="label">{{ __('Curso / Asignatura') }}</div>
                    <div class="value">{{ $course?->fullname ?? '—' }}</div>
                </div>
                <div class="card">
                    <div class="label">{{ __('Examen') }}</div>
                    <div class="value">{{ $quizTitle }}</div>
                </div>
                <div class="card">
                    <div class="label">{{ __('Fecha de Finalización') }}</div>
                    <div class="value">{{ ($attempt->finished_at ?? $attempt->updated_at)?->format('d/m/Y h:i A') }}</div>
                </div>
                <div class="card">
                    <div class="label">{{ __('Total de Preguntas') }}</div>
                    <div class="value">{{ $totalQuestions }}</div>
                </div>
            </div>

            <div class="score-box">
                @if($showScore)
                    <div class="label">{{ __('Resultado Obtenido') }}</div>
                    <div class="score-big">{{ number_format((float) $attempt->total_score, 2) }} <span style="font-size:18px; color:#6366f1;">/ {{ number_format($maxPts, 2) }} pts ({{ $percentage }}%)</span></div>
                    <div style="margin-top:8px; font-size:13px; font-weight:700; color:#475569;">
                        {{ __('Aciertos:') }} {{ $correctCount }} / {{ $totalQuestions }}
                    </div>
                @else
                    <div class="label">{{ __('Estado de Evaluación') }}</div>
                    <div style="font-size:22px; font-weight:900; color:#312e81; margin-top:8px;">✅ {{ __('Examen Completado y Registrado') }}</div>
                    <div style="margin-top:6px; font-size:12px; color:#64748b;">{{ __('La calificación detallada se encuentra reservada por la institución.') }}</div>
                @endif

                @if($isExcellent)
                    <div class="badge-excellent">
                        🏆 {{ __('¡Desempeño Excelente! Candidato a Reconocimiento en Público') }}
                    </div>
                @endif
            </div>

            <p style="font-size:12px; color:#64748b; line-height:1.6; text-align:center;">
                {{ __('Este documento certifica únicamente el resultado general obtenido en la evaluación. Por políticas de seguridad académica, el contenido de las preguntas y respuestas no se incluye en el reporte.') }}
            </p>
        </div>

        <div class="footer">
            <span>{{ config('app.name', 'SynapEdu') }} — {{ __('Documento generado electrónicamente') }}</span>
            <span>{{ now()->format('d/m/Y H:i') }}</span>
        </div>
    </div>
</body>
</html>
