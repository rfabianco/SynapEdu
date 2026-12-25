<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    public const SUPPORTED_LOCALES = [
        'es' => ['name' => 'Español', 'flag' => '🇪🇸', 'short' => 'ES', 'html_lang' => 'es'],
        'en' => ['name' => 'English (US)', 'flag' => '🇺🇸', 'short' => 'EN-US', 'html_lang' => 'en-US'],
        'fr' => ['name' => 'Français', 'flag' => '🇫🇷', 'short' => 'FR', 'html_lang' => 'fr'],
        'pt' => ['name' => 'Português', 'flag' => '🇧🇷', 'short' => 'PT', 'html_lang' => 'pt-BR'],
        'de' => ['name' => 'Deutsch', 'flag' => '🇩🇪', 'short' => 'DE', 'html_lang' => 'de'],
        'it' => ['name' => 'Italiano', 'flag' => '🇮🇹', 'short' => 'IT', 'html_lang' => 'it'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $globalDefault = Cache::get('app_global_locale');

        if ($user) {
            $instLocale = $user->institution?->default_locale;
            if ($user->hasRole(['super_admin', 'admin', 'manager'])) {
                $locale = Session::get('app_locale')
                    ?? $instLocale
                    ?? $globalDefault
                    ?? $request->cookie('app_locale')
                    ?? config('app.locale', 'es');
            } else {
                // Los estudiantes y docentes siempre heredan el idioma configurado por el Administrador de su institución
                $locale = $instLocale
                    ?? $globalDefault
                    ?? config('app.locale', 'es');
            }
        } else {
            $locale = Session::get('app_locale')
                ?? $request->cookie('app_locale')
                ?? $globalDefault
                ?? config('app.locale', 'es');
        }

        if (!array_key_exists($locale, self::SUPPORTED_LOCALES)) {
            $locale = 'es';
        }

        App::setLocale($locale);

        $response = $next($request);

        // Traducir respuestas HTML y actualizaciones dinámicas de Livewire (/livewire/update)
        // en todo el sistema (incluyendo el módulo de estudiantes y el editor/vista de exámenes).
        // La protección anti-traducción en exámenes solo bloquea traductores externos del navegador (Google Translate).
        if ($locale !== 'es') {
            $contentType = (string) $response->headers->get('Content-Type', '');

            if (!$request->is('livewire/*') && method_exists($response, 'getContent') && str_contains($contentType, 'text/html')) {
                $content = $response->getContent();
                if (is_string($content) && $content !== '') {
                    $response->setContent(\App\Support\UiTranslator::translateHtml($content, $locale));
                }
            } elseif ($request->is('livewire/update') && str_contains($contentType, 'application/json') && method_exists($response, 'getContent')) {
                $payload = json_decode((string) $response->getContent(), true);
                if (is_array($payload) && !empty($payload['components'])) {
                    $changed = false;
                    foreach ($payload['components'] as &$comp) {
                        if (isset($comp['effects']['html']) && is_string($comp['effects']['html'])) {
                            $comp['effects']['html'] = \App\Support\UiTranslator::translateHtml($comp['effects']['html'], $locale);
                            $changed = true;
                        }
                    }
                    unset($comp);
                    if ($changed) {
                        $response->setContent(json_encode($payload, JSON_UNESCAPED_UNICODE));
                    }
                }
            }
        }

        return $response;
    }
}
