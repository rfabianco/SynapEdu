<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Credenciales de Acceso y Habilitación de Examen</title>
</head>
<body style="margin:0; padding:0; background-color:#f3f4f6; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color:#1f2937;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f4f6; padding:30px 15px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:620px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 10px 25px rgba(0,0,0,0.08); border:1px solid #e5e7eb;">
                    <!-- Encabezado Institucional -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #1e1b4b 0%, #4338ca 100%); padding:28px 32px; color:#ffffff; text-align:center;">
                            <div style="display:inline-block; background-color:rgba(255,255,255,0.18); padding:5px 14px; border-radius:999px; font-size:12px; font-weight:700; letter-spacing:0.5px; text-transform:uppercase;">
                                🏫 {{ $institutionName }}
                            </div>
                            <h1 style="margin:14px 0 6px; font-size:22px; font-weight:800; color:#ffffff;">
                                ¡Tu Examen Ya Está Habilitado!
                            </h1>
                            <p style="margin:0; font-size:13px; color:#e0e7ff;">
                                Notificación oficial de acceso y programación de evaluación académica
                            </p>
                        </td>
                    </tr>

                    <!-- Cuerpo del Mensaje -->
                    <tr>
                        <td style="padding:30px 32px;">
                            <p style="margin:0 0 14px; font-size:15px; color:#111827;">
                                Estimado(a) estudiante <strong>{{ $student->name }}</strong>,
                            </p>
                            <p style="margin:0 0 22px; font-size:14px; line-height:1.6; color:#4b5563;">
                                Te informamos que tu evaluación académica <strong>«{{ $examTitle }}»</strong> correspondiente a <strong>{{ $courseName }}</strong> ya se encuentra <strong>habilitada</strong> en nuestra plataforma educativa. A continuación encontrarás las fechas oficiales de presentación y tus credenciales personales de ingreso:
                            </p>

                            <!-- Bloque 1: Programación del Examen (Fecha y Hora de Inicio y Terminación) -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#eff6ff; border:1px solid #bfdbfe; border-left:5px solid #2563eb; border-radius:12px; margin-bottom:22px;">
                                <tr>
                                    <td style="padding:18px 20px;">
                                        <div style="font-size:12px; font-weight:800; text-transform:uppercase; color:#1e40af; letter-spacing:0.5px; margin-bottom:10px;">
                                            📅 Datos y Horario Oficial del Examen
                                        </div>
                                        <table width="100%" cellpadding="4" cellspacing="0" style="font-size:13px; color:#1e3a8a;">
                                            <tr>
                                                <td width="42%" style="font-weight:700;">📝 Examen Habilitado:</td>
                                                <td style="font-weight:800; color:#111827;">{{ $examTitle }}</td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:700;">📚 Curso / Asignatura:</td>
                                                <td>{{ $courseName }}</td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:700;">🟢 Fecha y Hora de Inicio:</td>
                                                <td style="font-weight:800; color:#047857;">{{ $startDateTimeFormatted }}</td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:700;">🔴 Fecha y Hora de Terminación:</td>
                                                <td style="font-weight:800; color:#dc2626;">{{ $endDateTimeFormatted }}</td>
                                            </tr>
                                            @if($timeLimitMinutes)
                                                <tr>
                                                    <td style="font-weight:700;">⏱️ Duración del Intento:</td>
                                                    <td style="font-weight:700;">{{ $timeLimitMinutes }} minutos</td>
                                                </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Bloque 2: Credenciales de Acceso del Estudiante -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc; border:2px dashed #6366f1; border-radius:12px; margin-bottom:22px;">
                                <tr>
                                    <td style="padding:20px;">
                                        <div style="font-size:12px; font-weight:800; text-transform:uppercase; color:#4338ca; letter-spacing:0.5px; margin-bottom:12px;">
                                            🔑 Tus Credenciales Personales de Acceso
                                        </div>
                                        <table width="100%" cellpadding="6" cellspacing="0" style="font-size:14px;">
                                            <tr>
                                                <td width="42%" style="color:#4b5563; font-weight:700;">👤 Usuario de Acceso:</td>
                                                <td>
                                                    <span style="background-color:#e0e7ff; color:#1e1b4b; padding:4px 10px; border-radius:6px; font-family:Consolas, monospace; font-weight:800; font-size:15px;">
                                                        {{ $student->username ?? $student->email }}
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="color:#4b5563; font-weight:700;">🔒 Contraseña:</td>
                                                <td>
                                                    <span style="background-color:#d1fae5; color:#065f46; padding:4px 10px; border-radius:6px; font-family:Consolas, monospace; font-weight:800; font-size:15px;">
                                                        {{ $plainPassword }}
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="color:#4b5563; font-weight:700;">🌐 Enlace de Ingreso:</td>
                                                <td>
                                                    <a href="{{ $loginUrl }}" style="color:#4f46e5; font-weight:700; text-decoration:underline;">
                                                        {{ $loginUrl }}
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            @if($customNote)
                                <div style="background-color:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:14px 16px; margin-bottom:22px; font-size:13px; color:#92400e;">
                                    <strong>📌 Indicaciones adicionales:</strong><br>
                                    {{ $customNote }}
                                </div>
                            @endif

                            <!-- Botón de Acción -->
                            <div style="text-align:center; margin:26px 0 10px;">
                                <a href="{{ $loginUrl }}"
                                   style="display:inline-block; background-color:#4f46e5; color:#ffffff; font-weight:800; font-size:14px; padding:14px 28px; border-radius:12px; text-decoration:none; box-shadow:0 4px 12px rgba(79,70,229,0.3);">
                                    🚀 Ingresar a la Plataforma Ahora →
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Pie de Correo -->
                    <tr>
                        <td style="background-color:#f9fafb; border-top:1px solid #e5e7eb; padding:18px 32px; text-align:center; font-size:12px; color:#6b7280;">
                            Este es un mensaje automático enviado por <strong>{{ $institutionName }}</strong>.<br>
                            Por favor ingresa puntualmente dentro de la fecha y hora establecidas.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

