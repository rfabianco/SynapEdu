<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'AppsQuiz') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-appsquiz.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        <script>
            (function () {
                const applyTheme = (mode) => {
                    const m = mode || localStorage.getItem('appsquiz_theme') || 'system';
                    const isDark = m === 'dark' || (m === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', isDark);
                };
                window.setAppTheme = function (mode) {
                    localStorage.setItem('appsquiz_theme', mode);
                    applyTheme(mode);
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: mode }));
                };
                applyTheme();
                document.addEventListener('livewire:navigated', () => applyTheme());
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 dark:text-gray-100 antialiased">
        <div class="min-h-screen flex flex-col justify-center items-center p-4 sm:p-6 bg-gradient-to-br from-slate-100 via-sky-50 to-indigo-100 dark:from-slate-950 dark:via-slate-900 dark:to-indigo-950 relative overflow-hidden">
            <!-- Fondos decorativos sutiles -->
            <div class="pointer-events-none absolute -top-24 -left-24 h-96 w-96 rounded-full bg-sky-400/20 blur-3xl dark:bg-sky-600/15"></div>
            <div class="pointer-events-none absolute -bottom-24 -right-24 h-96 w-96 rounded-full bg-indigo-400/20 blur-3xl dark:bg-indigo-600/15"></div>

            <!-- Selector flotante de Tema (Claro / Oscuro / Sistema) -->
            <div class="absolute top-4 right-4 z-20 flex items-center gap-2">
                <div x-data="{ theme: localStorage.getItem('appsquiz_theme') || 'system' }"
                     x-on:theme-changed.window="theme = $event.detail"
                     class="inline-flex items-center rounded-xl bg-white/90 dark:bg-slate-800/90 backdrop-blur-md border border-gray-200 dark:border-slate-700 p-1 shadow-sm text-xs">
                    <button type="button" @click="window.setAppTheme('light')" title="{{ __('Claro') }}"
                        :class="theme === 'light' ? 'bg-amber-100 text-amber-800 font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800'"
                        class="px-2.5 py-1 rounded-lg transition">☀️</button>
                    <button type="button" @click="window.setAppTheme('dark')" title="{{ __('Oscuro') }}"
                        :class="theme === 'dark' ? 'bg-indigo-600 text-white font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800'"
                        class="px-2.5 py-1 rounded-lg transition">🌙</button>
                    <button type="button" @click="window.setAppTheme('system')" title="{{ __('Sistema') }}"
                        :class="theme === 'system' ? 'bg-slate-200 dark:bg-slate-600 text-slate-900 dark:text-white font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800'"
                        class="px-2.5 py-1 rounded-lg transition">💻</button>
                </div>
            </div>

            <!-- Tarjeta Principal Profesional -->
            <div class="relative z-10 w-full max-w-4xl rounded-3xl bg-white dark:bg-slate-900 shadow-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden grid grid-cols-1 md:grid-cols-12">
                <!-- Panel Izquierdo Institucional / Marca -->
                <div class="md:col-span-5 bg-gradient-to-br from-[#0b2545] via-[#123c73] to-[#0284c7] p-8 sm:p-10 text-white flex flex-col justify-between relative overflow-hidden">
                    <div class="pointer-events-none absolute -right-12 -bottom-12 h-48 w-48 rounded-full bg-cyan-400/20 blur-2xl"></div>
                    <div class="pointer-events-none absolute -left-10 top-10 h-32 w-32 rounded-full bg-amber-400/10 blur-2xl"></div>

                    <div class="relative z-10 flex flex-col items-center md:items-start text-center md:text-left">
                        <a href="/" wire:navigate class="inline-flex items-center justify-center rounded-2xl bg-white p-3.5 shadow-xl ring-4 ring-white/15 transition hover:scale-[1.02]">
                            <img src="{{ asset('images/logo-appsquiz.png') }}" alt="{{ config('app.name', 'AppsQuiz') }}"
                                class="h-20 w-auto object-contain" decoding="sync">
                        </a>

                        <h1 class="mt-6 text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                            {{ config('app.name', 'AppsQuiz') }}
                        </h1>
                        <p class="mt-2 text-xs sm:text-sm text-sky-100/90 leading-relaxed">
                            Plataforma Académica y Evaluaciones Inteligentes para Instituciones Educativas.
                        </p>
                    </div>

                    <div class="relative z-10 mt-8 hidden md:block space-y-3 text-xs text-sky-50/90">
                        <div class="flex items-center gap-2.5 bg-white/10 backdrop-blur-sm rounded-xl px-3.5 py-2.5 border border-white/10">
                            <span class="text-base">🛡️</span>
                            <span class="font-semibold">Evaluaciones seguras con control anti-copia</span>
                        </div>
                        <div class="flex items-center gap-2.5 bg-white/10 backdrop-blur-sm rounded-xl px-3.5 py-2.5 border border-white/10">
                            <span class="text-base">🎓</span>
                            <span class="font-semibold">Aula virtual y calificaciones en tiempo real</span>
                        </div>
                        <div class="flex items-center gap-2.5 bg-white/10 backdrop-blur-sm rounded-xl px-3.5 py-2.5 border border-white/10">
                            <span class="text-base">🔐</span>
                            <span class="font-semibold">Acceso cifrado y verificación en dos pasos</span>
                        </div>
                    </div>
                </div>

                <!-- Panel Derecho: Formulario -->
                <div class="md:col-span-7 p-7 sm:p-10 flex flex-col justify-center bg-white dark:bg-slate-900">
                    {{ $slot }}
                </div>
            </div>

            <p class="relative z-10 mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
                © {{ date('Y') }} {{ config('app.name', 'AppsQuiz') }} • Campus Virtual Institucional
            </p>
        </div>
    </body>
</html>
