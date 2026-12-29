<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class HtmlMediaOptimizer
{
    /**
     * Extrae imágenes incrustadas en base64 (data:image/...;base64,...) dentro del HTML de Summernote
     * y las guarda como archivos estáticos ligeros en storage/app/public/editor-media,
     * reduciendo el tamaño de las filas en la base de datos y las respuestas de Livewire de Megabytes a pocos bytes.
     */
    public static function clean(?string $html, ?int $institutionId = null): ?string
    {
        if (empty($html)) {
            return $html;
        }

        // 1. Sanitización Anti-XSS para HTML proveniente de editores enriquecidos (Summernote)
        $html = self::sanitizeHtml($html);

        if (!str_contains($html, 'data:image/')) {
            return $html;
        }

        $instId = $institutionId ?? auth()->user()?->institution_id;
        $folder = InstitutionStorageManager::baseFolder(null, $instId) . '/editor-media';

        return preg_replace_callback(
            '/src=["\']data:image\/(png|jpeg|jpg|gif|webp);base64,([^"\']+)["\']/i',
            function (array $matches) use ($folder) {
                $ext = strtolower($matches[1]);
                if ($ext === 'jpeg') {
                    $ext = 'jpg';
                }

                $rawBase64 = $matches[2];
                $binary = base64_decode($rawBase64, true);

                if ($binary === false || strlen($binary) < 16) {
                    return $matches[0];
                }

                $hash = md5($binary);
                $relativePath = "{$folder}/img_{$hash}.{$ext}";

                if (!Storage::disk('public')->exists($relativePath)) {
                    Storage::disk('public')->put($relativePath, $binary);
                }

                return 'src="/storage/' . $relativePath . '" loading="lazy"';
            },
            $html
        );
    }

    /**
     * Elimina etiquetas peligrosas (<script>, <object>, <embed>, <form>, <meta>, <base>, <applet>, <style>)
     * y atributos de eventos JavaScript (onload, onerror, onclick, javascript:, vbscript:, data:text/html).
     */
    public static function sanitizeHtml(string $html): string
    {
        // Eliminar bloques completos de script, style, object, embed, applet, form
        $html = preg_replace('/<(script|style|object|embed|applet|form|meta|base|link)\b[^>]*>.*?<\/\1>/is', '', $html);
        // Eliminar etiquetas huérfanas o autocerradas peligrosas
        $html = preg_replace('/<\/?(script|style|object|embed|applet|form|meta|base|link|frame|frameset)\b[^>]*>/i', '', $html);

        // Validar iframes: permitir únicamente embeds legítimos de YouTube/Vimeo si el docente insertó video
        $html = preg_replace_callback('/<iframe\b([^>]*)>(.*?)<\/iframe>/is', function ($m) {
            $attrs = $m[1];
            if (preg_match('/src=["\']https:\/\/(www\.)?(youtube\.com\/embed\/|player\.vimeo\.com\/)[^"\']+["\']/i', $attrs)) {
                $cleanAttrs = preg_replace('/\bon[a-z]+\s*=\s*(?:["\'][^"\']*["\']|[^\s>]+)/i', '', $attrs);
                return '<iframe' . $cleanAttrs . '></iframe>';
            }
            return '';
        }, $html);

        // Eliminar cualquier atributo de evento inline on* (onclick, onerror, onload, onmouseover, etc.)
        $html = preg_replace('/\s+on[a-zA-Z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);

        // Neutralizar protocolos peligrosos javascript:, vbscript: o data:text/html en href/src
        $html = preg_replace('/(href|src|action|xlink:href)\s*=\s*(["\'])\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"\']*\2/i', '$1=$2#$2', $html);

        return $html;
    }

    /**
     * Convierte una URL de YouTube, Vimeo o archivo local /storage/*.mp4|webm|ogg
     * en un arreglo seguro para renderizar el reproductor de video.
     */
    public static function resolveVideoEmbed(?string $url, bool $strictMode = false): ?array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        // YouTube (watch?v=, youtu.be/, shorts/, embed/)
        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,20})/i', $url, $m)) {
            $params = $strictMode
                ? '?enablejsapi=1&controls=0&disablekb=1&fs=0&rel=0&modestbranding=1'
                : '?enablejsapi=1&rel=0';
            return [
                'kind'     => 'iframe',
                'provider' => 'youtube',
                'video_id' => $m[1],
                'src'      => 'https://www.youtube.com/embed/' . $m[1] . $params,
            ];
        }

        // Vimeo
        if (preg_match('/vimeo\.com\/(?:video\/)?(\d{5,15})/i', $url, $m)) {
            $params = $strictMode ? '?api=1&controls=0' : '?api=1';
            return [
                'kind'     => 'iframe',
                'provider' => 'vimeo',
                'video_id' => $m[1],
                'src'      => 'https://player.vimeo.com/video/' . $m[1] . $params,
            ];
        }

        // Video subido en almacenamiento local (/storage/...mp4/webm/ogg) o enlace directo https://...mp4/webm/ogg
        if (preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $url) && (str_starts_with($url, '/storage/') || preg_match('/^https?:\/\//i', $url))) {
            return [
                'kind'     => 'video',
                'provider' => 'html5',
                'video_id' => null,
                'src'      => $url,
            ];
        }

        return null;
    }
}
