<?php

namespace App\Support;

use App\Models\Institution;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class InstitutionStorageManager
{
    /**
     * Retorna el nombre de carpeta raíz único y limpio para una institución.
     * Ejemplo: institutions/inst_1_COL-SANJOSE
     */
    public static function baseFolder(?Institution $institution, ?int $institutionId = null): string
    {
        if (!$institution && $institutionId) {
            $institution = Institution::find($institutionId);
        }

        if ($institution) {
            $slugCode = Str::slug($institution->code ?: $institution->name, '-');
            $slugCode = strtoupper(substr($slugCode ?: 'INST', 0, 30));
            return "institutions/inst_{$institution->id}_{$slugCode}";
        }

        if ($institutionId) {
            return "institutions/inst_{$institutionId}";
        }

        return 'institutions/general';
    }

    /**
     * Inicializa el árbol de directorios físico de almacenamiento para una institución.
     */
    public static function ensureFoldersExist(Institution $institution): string
    {
        $base = self::baseFolder($institution);
        $disk = Storage::disk('public');

        foreach (['logos', 'banners', 'courses', 'receipts', 'editor-media'] as $sub) {
            $disk->makeDirectory("{$base}/{$sub}");
        }

        return $base;
    }

    /**
     * Calcula el tamaño total ocupado (bytes y formato humano) y número de archivos de la institución.
     */
    public static function getStorageStats(Institution $institution): array
    {
        $base = self::baseFolder($institution);
        $disk = Storage::disk('public');

        if (!$disk->exists($base)) {
            return ['files' => 0, 'bytes' => 0, 'human' => '0 KB', 'path' => $base];
        }

        $files = $disk->allFiles($base);
        $totalBytes = 0;
        foreach ($files as $f) {
            $totalBytes += $disk->size($f);
        }

        return [
            'files' => count($files),
            'bytes' => $totalBytes,
            'human' => self::formatBytes($totalBytes),
            'path'  => $base,
        ];
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) return '0 KB';
        $units = ['B', 'KB', 'MB', 'GB'];
        $pow = (int) floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }

    /**
     * Genera un paquete ZIP completo con:
     *  - Todos los datos de la institución en JSON y CSV legibles (institución, usuarios, categorías, cursos, secciones, actividades, exámenes, preguntas, intentos, calificaciones, pagos)
     *  - Todos los archivos multimedia (logos, banners, imágenes, videos, GIFs, comprobantes de pago, imágenes de preguntas)
     *  - Un archivo README_ENTREGA.txt explicando el contenido del paquete.
     */
    public static function buildExportZip(Institution $institution): string
    {
        $institution->load([
            'payments',
            'users.roles',
            'categories',
            'courses.sections.activities.actable',
            'courses.enrollments.user',
        ]);

        $tempDir = storage_path('app/temp-exports');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $safeCode = Str::slug($institution->code ?: $institution->name, '_');
        $zipPath = "{$tempDir}/respaldo_institucion_{$institution->id}_{$safeCode}_" . now()->format('Ymd_His') . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo crear el archivo ZIP de exportación.');
        }

        // 1. Recolectar cursos, exámenes, preguntas e intentos de la institución
        $courseIds = $institution->courses->pluck('id')->all();
        $quizzes = \App\Models\Quiz::with(['questions', 'attempts.user', 'attempts.answers', 'payments.student', 'resetLogs'])
            ->whereHas('activity.section', fn($q) => $q->whereIn('course_id', $courseIds))
            ->get();

        // 2. Construir JSON maestro de respaldo (datos estructurados completos)
        $exportPayload = [
            'exported_at' => now()->toIso8601String(),
            'platform'    => config('app.name', 'AppsQuiz'),
            'institution' => $institution->only([
                'id', 'name', 'code', 'type', 'nit_tax_id', 'contact_name', 'email', 'phone', 'address',
                'logo_path', 'banner_title', 'banner_subtitle', 'banner_media_type', 'banner_media_path',
                'banner_layout', 'banner_size', 'banner_style', 'banner_bg_color', 'banner_accent_color',
                'banner_text_color', 'banner_items', 'monthly_fee', 'subscription_start', 'subscription_end', 'is_active',
            ]),
            'users' => $institution->users->map(fn($u) => [
                'id'          => $u->id,
                'name'        => $u->name,
                'username'    => $u->username,
                'document_id' => $u->document_id,
                'email'       => $u->email,
                'roles'       => $u->getRoleNames()->values()->all(),
                'created_at'  => $u->created_at?->toIso8601String(),
            ])->values()->all(),
            'categories' => $institution->categories->toArray(),
            'courses' => $institution->courses->map(fn($c) => [
                'id'           => $c->id,
                'fullname'     => $c->fullname,
                'shortname'    => $c->shortname,
                'category_id'  => $c->category_id,
                'summary'      => $c->summary,
                'is_published' => $c->is_published,
                'enrollments'  => $c->enrollments->map(fn($e) => [
                    'user_id'   => $e->user_id,
                    'user_name' => $e->user?->name,
                    'username'  => $e->user?->username,
                    'role'      => $e->role,
                    'status'    => $e->status,
                ])->values()->all(),
                'sections'     => $c->sections->map(fn($s) => [
                    'id'         => $s->id,
                    'title'      => $s->title,
                    'summary'    => $s->summary,
                    'order'      => $s->order,
                    'activities' => $s->activities->map(fn($a) => [
                        'id'          => $a->id,
                        'title'       => $a->title,
                        'type'        => $a->type,
                        'description' => $a->description,
                        'max_score'   => $a->max_score,
                        'actable_id'  => $a->actable_id,
                    ])->values()->all(),
                ])->values()->all(),
            ])->values()->all(),
            'quizzes_and_grades' => $quizzes->map(fn($q) => [
                'id'                 => $q->id,
                'title'              => $q->activity?->title,
                'time_limit_minutes' => $q->time_limit_minutes,
                'max_grade'          => $q->max_grade,
                'is_paid'            => $q->is_paid,
                'price'              => $q->price,
                'parts_config'       => $q->parts_config,
                'questions'          => $q->questions->toArray(),
                'attempts'           => $q->attempts->map(fn($att) => [
                    'id'             => $att->id,
                    'student_name'   => $att->user?->name,
                    'username'       => $att->user?->username,
                    'attempt_number' => $att->attempt_number,
                    'status'         => $att->status,
                    'total_score'    => $att->total_score,
                    'started_at'     => $att->started_at?->toIso8601String(),
                    'finished_at'    => $att->finished_at?->toIso8601String(),
                    'expelled_count' => $att->expelled_count,
                    'answers'        => $att->answers->toArray(),
                ])->values()->all(),
                'student_payments'   => $q->payments->toArray(),
                'reset_logs'         => $q->resetLogs->toArray(),
            ])->values()->all(),
            'subscription_payments' => $institution->payments->toArray(),
        ];

        $zip->addFromString('datos/respaldo_completo.json', json_encode($exportPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // 3. CSV legible de Usuarios / Estudiantes para Excel
        $csvUsers = "\xEF\xBB\xBFID;Nombre Completo;Usuario;Documento;Correo;Roles;Fecha Registro\n";
        foreach ($exportPayload['users'] as $u) {
            $csvUsers .= implode(';', [
                $u['id'],
                '"' . str_replace('"', '""', $u['name'] ?? '') . '"',
                '"' . str_replace('"', '""', $u['username'] ?? '') . '"',
                '"' . str_replace('"', '""', $u['document_id'] ?? '') . '"',
                '"' . str_replace('"', '""', $u['email'] ?? '') . '"',
                '"' . implode(', ', $u['roles']) . '"',
                $u['created_at'] ?? '',
            ]) . "\n";
        }
        $zip->addFromString('datos/usuarios_y_estudiantes.csv', $csvUsers);

        // 4. CSV legible de Calificaciones / Intentos de Exámenes para Excel
        $csvGrades = "\xEF\xBB\xBFExamen;Estudiante;Usuario;Intento;Estado;Puntaje Obtenido;Puntaje Maximo;Inicio;Finalizacion\n";
        foreach ($exportPayload['quizzes_and_grades'] as $qz) {
            foreach ($qz['attempts'] as $att) {
                $csvGrades .= implode(';', [
                    '"' . str_replace('"', '""', $qz['title'] ?? ('Examen #' . $qz['id'])) . '"',
                    '"' . str_replace('"', '""', $att['student_name'] ?? '') . '"',
                    '"' . str_replace('"', '""', $att['username'] ?? '') . '"',
                    $att['attempt_number'],
                    $att['status'],
                    $att['total_score'],
                    $qz['max_grade'],
                    $att['started_at'] ?? '',
                    $att['finished_at'] ?? '',
                ]) . "\n";
            }
        }
        $zip->addFromString('datos/calificaciones_examenes.csv', $csvGrades);

        // 5. Empaquetar todos los archivos físicos del espacio de almacenamiento de la institución
        $disk = Storage::disk('public');
        $baseFolder = self::baseFolder($institution);
        $addedMediaFiles = [];

        if ($disk->exists($baseFolder)) {
            foreach ($disk->allFiles($baseFolder) as $relFile) {
                $absPath = $disk->path($relFile);
                if (is_file($absPath)) {
                    $insideZip = 'archivos/' . ltrim(str_replace($baseFolder, '', $relFile), '/');
                    $zip->addFile($absPath, $insideZip);
                    $addedMediaFiles[$relFile] = true;
                }
            }
        }

        // 6. También incluir archivos antiguos referenciados en BD (logo, banners, comprobantes, imágenes de preguntas)
        $legacyPaths = [];
        if ($institution->logo_path && str_starts_with($institution->logo_path, '/storage/')) {
            $legacyPaths['logos/' . basename($institution->logo_path)] = substr($institution->logo_path, 9);
        }
        if ($institution->banner_media_path && str_starts_with($institution->banner_media_path, '/storage/')) {
            $legacyPaths['banners/' . basename($institution->banner_media_path)] = substr($institution->banner_media_path, 9);
        }
        if (is_array($institution->banner_items)) {
            foreach ($institution->banner_items as $item) {
                $u = $item['url'] ?? '';
                if (str_starts_with($u, '/storage/')) {
                    $legacyPaths['banners/' . basename($u)] = substr($u, 9);
                }
            }
        }
        foreach ($quizzes as $qz) {
            foreach ($qz->payments as $pay) {
                if ($pay->receipt_image && str_starts_with($pay->receipt_image, '/storage/')) {
                    $legacyPaths['receipts/' . basename($pay->receipt_image)] = substr($pay->receipt_image, 9);
                }
            }
            foreach ($qz->questions as $question) {
                preg_match_all('/\/storage\/([^\s"\'<>]+)/', ($question->question_text ?? '') . ' ' . ($question->general_feedback ?? ''), $m);
                foreach ($m[1] ?? [] as $foundRel) {
                    $legacyPaths['editor-media/' . basename($foundRel)] = $foundRel;
                }
            }
        }

        foreach ($legacyPaths as $targetInside => $relPath) {
            if (!isset($addedMediaFiles[$relPath]) && $disk->exists($relPath)) {
                $abs = $disk->path($relPath);
                if (is_file($abs)) {
                    $zip->addFile($abs, 'archivos/' . $targetInside);
                    $addedMediaFiles[$relPath] = true;
                }
            }
        }

        // 7. Archivo README informativo para la entrega oficial a la institución
        $readme = "========================================================================\n"
            . "PAQUETE OFICIAL DE ENTREGA DE DATOS Y MULTIMEDIA — {$institution->name}\n"
            . "========================================================================\n"
            . "Código Institucional : {$institution->code}\n"
            . "Fecha de Generación  : " . now()->format('d/m/Y H:i:s') . "\n"
            . "Total Usuarios       : " . count($exportPayload['users']) . "\n"
            . "Total Cursos         : " . count($exportPayload['courses']) . "\n"
            . "Total Exámenes       : " . count($exportPayload['quizzes_and_grades']) . "\n"
            . "Archivos Multimedia  : " . count($addedMediaFiles) . " archivo(s)\n\n"
            . "ESTRUCTURA DEL PAQUETE:\n"
            . " - datos/respaldo_completo.json      : Base de datos estructurada completa.\n"
            . " - datos/usuarios_y_estudiantes.csv  : Listado de usuarios y alumnos (abrir en Excel).\n"
            . " - datos/calificaciones_examenes.csv : Reporte de notas e intentos (abrir en Excel).\n"
            . " - archivos/logos/                   : Logo institucional.\n"
            . " - archivos/banners/                 : Banners, imágenes, GIFs y videos.\n"
            . " - archivos/receipts/                : Comprobantes de pago de exámenes.\n"
            . " - archivos/editor-media/            : Imágenes incrustadas en preguntas y cursos.\n";

        $zip->addFromString('README_ENTREGA.txt', $readme);
        $zip->close();

        return $zipPath;
    }
}
