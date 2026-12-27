<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Certificado de Reconocimiento') }} — {{ $attempt->user?->name }}</title>
    <style>
        @page { size: landscape; margin: 12mm; }
        body { font-family: Georgia, 'Times New Roman', serif; background: #0f172a; margin: 0; padding: 24px; color: #0f172a; }
        .actions { max-width: 980px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 10px; font-family: 'Segoe UI', sans-serif; }
        .btn { background: #f59e0b; color: #0f172a; border: 0; padding: 10px 18px; border-radius: 10px; font-weight: 800; font-size: 13px; cursor: pointer; }
        .btn-sec { background: #334155; color: #fff; }
        .cert-outer { max-width: 980px; margin: 0 auto; background: #fffdf7; padding: 18px; border-radius: 12px; box-shadow: 0 25px 60px rgba(0,0,0,.45); }
        .cert-border { border: 6px double #b45309; padding: 42px 52px; position: relative; text-align: center; background: radial-gradient(circle at top, #fffbeb 0%, #fffdf7 60%); }
        .logo { height: 70px; max-width: 220px; object-fit: contain; margin: 0 auto 14px; display: block; }
        .inst { font-family: 'Segoe UI', sans-serif; font-size: 13px; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: #92400e; }
        .title { font-size: 38px; font-weight: 700; color: #0b2545; margin: 14px 0 6px; letter-spacing: .04em; }
        .subtitle { font-family: 'Segoe UI', sans-serif; font-size: 13px; letter-spacing: .14em; text-transform: uppercase; color: #b45309; font-weight: 800; }
        .present { margin-top: 26px; font-size: 16px; color: #475569; font-style: italic; }
        .student { font-size: 36px; font-weight: 700; color: #1e3a8a; margin: 12px 0; border-bottom: 2px solid #d97706; display: inline-block; padding: 0 28px 6px; }
        .desc { max-width: 720px; margin: 18px auto 0; font-size: 16px; line-height: 1.7; color: #334155; }
        .score-pill { display: inline-block; margin-top: 18px; background: #fef3c7; border: 2px solid #d97706; color: #78350f; font-family: 'Segoe UI', sans-serif; font-weight: 900; font-size: 15px; padding: 8px 22px; border-radius: 999px; }
        .signatures { margin-top: 48px; display: flex; justify-content: space-around; gap: 40px; font-family: 'Segoe UI', sans-serif; }
        .sig-line { width: 240px; border-top: 1.5px solid #334155; padding-top: 8px; font-size: 12px; font-weight: 700; color: #334155; }
        @media print {
            body { background: #fff; padding: 0; }
            .actions { display: none !important; }
            .cert-outer { box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" class="btn" onclick="window.print()">🏆 {{ __('Descargar PDF / Imprimir Certificado') }}</button>
        <button type="button" class="btn btn-sec" onclick="window.close()">✕ {{ __('Cerrar') }}</button>
    </div>

    <div class="cert-outer">
        <div class="cert-border">
            @if($institution?->logo_path)
                <img src="{{ $institution->logo_path }}" alt="Logo" class="logo">
            @endif
            <div class="inst">{{ $institution?->name ?? config('app.name', 'SynapEdu') }}</div>
            <div class="title">{{ __('CERTIFICADO DE RECONOCIMIENTO') }}</div>
            <div class="subtitle">★ {{ __('EXCELENCIA ACADÉMICA') }} ★</div>

            <div class="present">{{ __('Se otorga el presente reconocimiento a:') }}</div>
            <div class="student">{{ $attempt->user?->name }}</div>

            <p class="desc">
                {{ __('Por su sobresaliente desempeño y dedicación demostrada en la evaluación') }}
                <strong>«{{ $quizTitle }}»</strong>
                @if($course)
                    {{ __('del curso') }} <strong>{{ $course->fullname }}</strong>,
                @endif
                {{ __('alcanzando un nivel de excelencia académica digno de reconocimiento público.') }}
            </p>

            <div class="score-pill">
                🏆 {{ __('Calificación de Excelencia:') }} {{ $percentage }}% ({{ number_format((float) $attempt->total_score, 2) }} / {{ number_format($maxPts, 2) }} pts)
            </div>

            <div class="signatures">
                <div>
                    <div class="sig-line">{{ __('Dirección / Administración Académica') }}</div>
                </div>
                <div>
                    <div class="sig-line">{{ __('Fecha de Emisión:') }} {{ ($attempt->finished_at ?? now())->format('d/m/Y') }}</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
