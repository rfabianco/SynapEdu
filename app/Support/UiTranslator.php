<?php

namespace App\Support;

class UiTranslator
{
    /**
     * Traduce automáticamente los textos visibles de la interfaz HTML usando lang/{locale}.json
     * sin alterar etiquetas HTML, scripts, estilos, textareas, bloques <code> ni atributos internos.
     * Evita reemplazos parciales dentro de palabras usando orden por longitud descendente y fronteras limpias.
     */
    public static function translateHtml(string $html, string $locale): string
    {
        if ($locale === 'es') {
            return $html;
        }

        $dict = self::getDictionary($locale);
        if (empty($dict)) {
            return $html;
        }

        $parts = preg_split(
            '/(<script\b[^>]*>.*?<\/script>|<style\b[^>]*>.*?<\/style>|<textarea\b[^>]*>.*?<\/textarea>|<code\b[^>]*>.*?<\/code>|<[^>]+>)/is',
            $html,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );

        if ($parts === false) {
            return $html;
        }

        $search = array_keys($dict);
        $replace = array_values($dict);
        $lowerSingleWords = self::getSingleWordRegexMap($locale, $dict);

        foreach ($parts as $i => $segment) {
            if ($segment === '') {
                continue;
            }

            if ($segment[0] === '<') {
                if (
                    !preg_match('/^<(script|style|textarea|code)\b/i', $segment)
                    && (str_contains($segment, 'placeholder=') || str_contains($segment, 'title=') || str_contains($segment, 'aria-label=') || str_contains($segment, 'data-confirm='))
                ) {
                    $parts[$i] = preg_replace_callback(
                        '/\b(placeholder|title|aria-label|data-confirm)="([^"]+)"/u',
                        function ($m) use ($search, $replace) {
                            $decoded = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            $translated = str_replace($search, $replace, $decoded);
                            return $m[1] . '="' . htmlspecialchars($translated, ENT_QUOTES, 'UTF-8') . '"';
                        },
                        $segment
                    );
                }
                continue;
            }

            if (preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]/u', $segment)) {
                // Primero reemplazar frases completas (respetando entidades HTML como &amp;)
                $hasEntities = str_contains($segment, '&');
                $working = $hasEntities ? html_entity_decode($segment, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $segment;

                $working = str_replace($search, $replace, $working);

                // Luego palabras sueltas exactas con límite de palabra para no corromper substrings
                if (!empty($lowerSingleWords)) {
                    $working = preg_replace(array_keys($lowerSingleWords), array_values($lowerSingleWords), $working);
                }

                $parts[$i] = $hasEntities ? htmlspecialchars($working, ENT_NOQUOTES, 'UTF-8') : $working;
            }
        }

        return implode('', $parts);
    }

    /**
     * Carga y ordena las frases de mayor a menor longitud para evitar reemplazos parciales.
     * Solo incluye claves de más de 1 palabra o claves largas/específicas.
     */
    protected static function getDictionary(string $locale): array
    {
        static $cache = [];

        if (isset($cache[$locale])) {
            return $cache[$locale];
        }

        $path = lang_path("{$locale}.json");
        if (!is_file($path)) {
            return $cache[$locale] = [];
        }

        $raw = json_decode(file_get_contents($path), true);
        if (!is_array($raw)) {
            return $cache[$locale] = [];
        }

        $phrases = [];
        foreach ($raw as $k => $v) {
            if (!is_string($k) || !is_string($v) || trim($k) === '') {
                continue;
            }
            // Las palabras sueltas muy cortas (<= 6 chars y sin espacio) se manejan con regex \b
            if (!str_contains($k, ' ') && mb_strlen($k) <= 6) {
                continue;
            }
            $phrases[$k] = $v;
        }

        uksort($phrases, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return $cache[$locale] = $phrases;
    }

    /**
     * Construye patrones con límites de palabra para traducciones de 1 palabra corta (ej. "de", "Todas", "Orden", "Editar").
     */
    protected static function getSingleWordRegexMap(string $locale, array $phrases): array
    {
        static $cache = [];

        if (isset($cache[$locale])) {
            return $cache[$locale];
        }

        $path = lang_path("{$locale}.json");
        if (!is_file($path)) {
            return $cache[$locale] = [];
        }

        $raw = json_decode(file_get_contents($path), true);
        if (!is_array($raw)) {
            return $cache[$locale] = [];
        }

        $patterns = [];
        foreach ($raw as $k => $v) {
            if (!is_string($k) || !is_string($v) || trim($k) === '' || isset($phrases[$k])) {
                continue;
            }
            // No reemplazar preposiciones/artículos como "de" para no corromper palabras o nombres propios
            if (in_array(mb_strtolower($k), ['de', 'la', 'el', 'en', 'y', 'o', 'a', 'no', 'si', 'sí'], true)) {
                continue;
            }
            $escaped = preg_quote($k, '/');
            $patterns['/(?<![\p{L}\p{N}_])' . $escaped . '(?![\p{L}\p{N}_])/u'] = str_replace(['\\', '$'], ['\\\\', '\\$'], $v);
        }

        return $cache[$locale] = $patterns;
    }
}
