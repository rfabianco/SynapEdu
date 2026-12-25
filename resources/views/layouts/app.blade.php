<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SynapEdu') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-appsquiz.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Summernote Lite CSS -->
        <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">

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
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
                    if ((localStorage.getItem('appsquiz_theme') || 'system') === 'system') applyTheme('system');
                });
                document.addEventListener('livewire:navigated', () => applyTheme());
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            /* Ajustes para que Summernote conviva perfectamente con Tailwind CSS */
            .note-editor.note-frame {
                border-radius: 0.75rem !important;
                border-color: #d1d5db !important;
                overflow: visible !important;
                background: #ffffff;
            }
            .note-toolbar {
                background-color: #f9fafb !important;
                border-bottom: 1px solid #e5e7eb !important;
                border-top-left-radius: 0.75rem !important;
                border-top-right-radius: 0.75rem !important;
                padding: 6px 10px !important;
                position: relative;
                z-index: 20;
            }
            .note-statusbar {
                border-bottom-left-radius: 0.75rem !important;
                border-bottom-right-radius: 0.75rem !important;
            }
            .note-dropdown-menu {
                z-index: 10050 !important;
            }
            .note-popover.popover {
                z-index: 10060 !important;
            }
            .note-editable {
                background-color: #ffffff !important;
                color: #111827 !important;
                min-height: 130px;
                font-size: 0.925rem;
                line-height: 1.5;
            }
            .note-editable ul { list-style-type: disc !important; padding-left: 1.5rem !important; }
            .note-editable ol { list-style-type: decimal !important; padding-left: 1.5rem !important; }
            .note-editable img { max-width: 100%; height: auto; border-radius: 0.5rem; margin: 0.5rem 0; }
            .note-editable img[style*="float: left"], .rich-content img[style*="float: left"] { float: left; margin-right: 1rem; margin-bottom: 0.5rem; }
            .note-editable img[style*="float: right"], .rich-content img[style*="float: right"] { float: right; margin-left: 1rem; margin-bottom: 0.5rem; }
            .note-editable img[data-align="center"]:not([style*="float: left"]):not([style*="float: right"]),
            .rich-content img[data-align="center"]:not([style*="float: left"]):not([style*="float: right"]) {
                display: block !important;
                margin-left: auto !important;
                margin-right: auto !important;
                float: none !important;
            }
            .rich-content::after { content: ""; display: table; clear: both; }
            .rich-content img { max-width: 100%; height: auto; border-radius: 0.5rem; margin: 0.5rem 0; display: inline-block; }
            .rich-content ul { list-style-type: disc; padding-left: 1.5rem; }
            .rich-content ol { list-style-type: decimal; padding-left: 1.5rem; }
            .rich-content p { margin-bottom: 0.4rem; }
        </style>
    </head>
    <body class="font-sans antialiased">
        <div
            x-data="{
                navLayout: localStorage.getItem('synapedu_nav_layout') || 'sidebar',
                sidebarCollapsed: localStorage.getItem('synapedu_sidebar_collapsed') === '1',
                mobileSidebarOpen: false,
                setNavLayout(mode) {
                    this.navLayout = mode;
                    localStorage.setItem('synapedu_nav_layout', mode);
                },
                toggleSidebar() {
                    if (window.innerWidth < 768) {
                        this.mobileSidebarOpen = !this.mobileSidebarOpen;
                    } else {
                        this.sidebarCollapsed = !this.sidebarCollapsed;
                        localStorage.setItem('synapedu_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
                    }
                }
            }"
            x-on:livewire:navigated.window="
                navLayout = localStorage.getItem('synapedu_nav_layout') || 'sidebar';
                sidebarCollapsed = localStorage.getItem('synapedu_sidebar_collapsed') === '1';
                mobileSidebarOpen = false;
            "
            class="min-h-screen bg-gray-100 dark:bg-gray-900"
        >
            <livewire:layout.navigation />

            <div :class="navLayout === 'sidebar' ? (sidebarCollapsed ? 'md:pl-20 transition-all duration-200' : 'md:pl-64 transition-all duration-200') : ''">
                <!-- Page Heading -->
                @if (isset($header))
                    <header class="bg-white dark:bg-gray-800 shadow-sm border-b border-gray-200/70 dark:border-gray-700">
                        <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endif

                <!-- Page Content -->
                <main>
                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- Modal Global Estético de Confirmación de Eliminación (Reemplaza window.confirm nativo) -->
        <div
            x-data="{
                open: false,
                message: '¿Estás seguro de eliminar este registro?',
                title: 'Confirmar Eliminación',
                onConfirm: null,
                show(detail) {
                    this.message = detail.message || '¿Estás seguro de realizar esta acción?';
                    this.title = detail.title || 'Confirmar Eliminación';
                    this.onConfirm = detail.onConfirm;
                    this.open = true;
                },
                confirm() {
                    this.open = false;
                    if (typeof this.onConfirm === 'function') {
                        this.onConfirm();
                    }
                    this.onConfirm = null;
                },
                cancel() {
                    this.open = false;
                    this.onConfirm = null;
                }
            }"
            x-on:open-delete-confirm.window="show($event.detail)"
            x-on:keydown.escape.window="if (open) cancel()"
            x-show="open"
            x-cloak
            class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm"
            style="z-index: 99999; display: none;"
        >
            <div
                x-show="open"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.away="cancel()"
                class="w-full max-w-md rounded-3xl bg-white dark:bg-gray-800 shadow-2xl border border-rose-200/80 dark:border-rose-900/50 overflow-hidden"
            >
                <div class="bg-gradient-to-r from-rose-600 to-red-600 px-6 py-4 flex items-center gap-3.5 text-white">
                    <div class="w-11 h-11 rounded-2xl bg-white/20 flex items-center justify-center text-2xl shrink-0 shadow-inner">
                        🗑️
                    </div>
                    <div class="flex-1">
                        <h3 class="text-base font-extrabold tracking-tight" x-text="title"></h3>
                        <p class="text-[11px] text-rose-100">{{ __('Esta acción es permanente y no se puede deshacer.') }}</p>
                    </div>
                    <button type="button" @click="cancel()" class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 flex items-center justify-center text-sm font-bold transition">
                        ✕
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    <p class="text-sm text-gray-700 dark:text-gray-200 leading-relaxed font-medium" x-text="message"></p>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" @click="cancel()"
                            class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-50 dark:hover:bg-gray-600 transition">
                            {{ __('Cancelar') }}
                        </button>
                        <button type="button" @click="confirm()"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-lg shadow-rose-600/25 transition inline-flex items-center gap-1.5">
                            <span>🗑️</span> {{ __('Sí, Eliminar') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interceptor global para que TODOS los botones data-confirm usen únicamente nuestro Modal Estético -->
        <script>
            if (!window.__synapeduConfirmBound) {
                window.__synapeduConfirmBound = true;
                window.addEventListener('click', function (e) {
                    const btn = e.target.closest('[data-confirm]');
                    if (!btn) return;
                    if (btn.dataset.confirmedBypass === '1') {
                        delete btn.dataset.confirmedBypass;
                        return;
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();

                    const msg = btn.getAttribute('data-confirm') || '¿Estás seguro de eliminar este elemento?';
                    window.dispatchEvent(new CustomEvent('open-delete-confirm', {
                        detail: {
                            title: @js(__('Confirmar Eliminación')),
                            message: msg,
                            onConfirm: () => {
                                btn.dataset.confirmedBypass = '1';
                                btn.click();
                            }
                        }
                    }));
                }, true);
            }
        </script>

        <!-- jQuery & Summernote Lite JS -->
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-es-ES.min.js"></script>
    </body>
</html>
