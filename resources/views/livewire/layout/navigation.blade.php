<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

@php
    $lockNavForStudent = request()->routeIs('quiz.show') && !auth()->user()->hasRole(['super_admin', 'admin', 'teacher', 'manager']);
    $isStudentInQuiz = $lockNavForStudent;
    $navLocales = \App\Http\Middleware\SetLocaleMiddleware::SUPPORTED_LOCALES;
    $currentLocale = app()->getLocale();
    $canSeeAdminNav = auth()->user()->hasRole(['admin', 'teacher', 'manager']) && (auth()->user()->isSoftwareOwner() || (auth()->user()->institution && auth()->user()->institution->hasActiveService()));
    $isAdminOrOwner = auth()->user()->isSoftwareOwner() || auth()->user()->hasRole(['super_admin', 'admin', 'manager']);
@endphp

<div>
    {{-- ================================================================================ --}}
    {{-- OPCIÓN 1: MENÚ LATERAL IZQUIERDO ESTILO ADMINLTE (navLayout === 'sidebar')        --}}
    {{-- ================================================================================ --}}
    <div x-show="navLayout === 'sidebar'" x-cloak>
        <!-- Overlay móvil -->
        <div x-show="mobileSidebarOpen" @click="mobileSidebarOpen = false"
             class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm md:hidden"></div>

        <!-- Sidebar Fijo Izquierdo -->
        <aside
            :class="[
                sidebarCollapsed ? 'md:w-20' : 'md:w-64',
                mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'
            ]"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-[#1e293b] text-slate-200 flex flex-col shadow-xl transition-all duration-200 border-r border-slate-800"
        >
            <!-- Marca / Logo Superior estilo AdminLTE -->
            <div class="h-16 bg-[#0b2545] px-4 flex items-center justify-between border-b border-slate-700/70 shrink-0">
                @if($lockNavForStudent)
                    <span class="flex items-center gap-2.5 min-w-0 cursor-default">
                        <span class="inline-flex items-center justify-center rounded-lg bg-white p-1 shadow shrink-0">
                            @if(auth()->user()->institution && auth()->user()->institution->logo_path)
                                <img src="{{ auth()->user()->institution->logo_path }}" alt="Logo" class="h-7 w-7 object-contain rounded" />
                            @else
                                <img src="{{ asset('images/logo-appsquiz.png') }}" alt="{{ config('app.name', 'SynapEdu') }}" class="h-7 w-7 object-contain" />
                            @endif
                        </span>
                        <span x-show="!sidebarCollapsed" class="text-base font-extrabold tracking-tight text-white truncate">
                            {{ config('app.name', 'SynapEdu') }}
                        </span>
                    </span>
                @else
                    <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex items-center justify-center rounded-lg bg-white p-1 shadow shrink-0">
                            @if(auth()->user()->institution && auth()->user()->institution->logo_path)
                                <img src="{{ auth()->user()->institution->logo_path }}" alt="Logo" class="h-7 w-7 object-contain rounded" />
                            @else
                                <img src="{{ asset('images/logo-appsquiz.png') }}" alt="{{ config('app.name', 'SynapEdu') }}" class="h-7 w-7 object-contain" />
                            @endif
                        </span>
                        <span x-show="!sidebarCollapsed" class="text-base font-extrabold tracking-tight text-white truncate">
                            {{ config('app.name', 'SynapEdu') }}
                        </span>
                    </a>
                @endif

                <button type="button" @click="mobileSidebarOpen = false" class="md:hidden text-slate-300 hover:text-white text-lg font-bold">✕</button>
            </div>

            <!-- Panel de Usuario en Sidebar (AdminLTE style) -->
            @php
                $navUser = auth()->user();
                $navPresets = \App\Models\User::avatarPresets();
            @endphp
            <div x-show="!sidebarCollapsed" class="px-4 py-3.5 border-b border-slate-700/70 flex items-center gap-3 bg-slate-800/40 shrink-0">
                @if($navUser->avatar_path)
                    <img src="{{ $navUser->avatar_path }}" alt="{{ $navUser->name }}" class="h-9 w-9 rounded-full object-cover border border-sky-400 shrink-0 shadow">
                @elseif($navUser->avatar_preset && isset($navPresets[$navUser->avatar_preset]))
                    <div class="h-9 w-9 rounded-full bg-gradient-to-br {{ $navPresets[$navUser->avatar_preset]['bg'] }} text-white text-base flex items-center justify-center shrink-0 shadow">
                        {{ $navPresets[$navUser->avatar_preset]['emoji'] }}
                    </div>
                @else
                    <div class="h-9 w-9 rounded-full bg-sky-600 text-white font-extrabold text-xs flex items-center justify-center shrink-0 shadow">
                        {{ strtoupper(substr($navUser->name, 0, 2)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <div class="text-xs font-bold text-white truncate" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                    <div class="flex items-center gap-1.5 text-[11px] text-emerald-400 font-semibold">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        <span>{{ __('En línea') }}</span>
                    </div>
                </div>
            </div>

            <!-- Menú Vertical -->
            <nav class="flex-1 overflow-y-auto py-3 space-y-1">
                <div x-show="!sidebarCollapsed" class="px-4 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                    {{ __('Navegación Principal') }}
                </div>

                @if(!$isStudentInQuiz)
                    <a href="{{ route('dashboard') }}" wire:navigate title="{{ __('Área Personal') }}"
                       class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold transition border-l-4 {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white border-sky-400 font-bold' : 'border-transparent text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        <span class="text-base shrink-0">🏠</span>
                        <span x-show="!sidebarCollapsed" class="truncate">{{ __('Área Personal') }}</span>
                    </a>

                    <a href="{{ route('student.reports') }}" wire:navigate title="{{ __('Reportes y Reconocimientos') }}"
                       class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold transition border-l-4 {{ request()->routeIs('student.reports*') ? 'bg-slate-800 text-amber-300 border-amber-400 font-bold' : 'border-transparent text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        <span class="text-base shrink-0">🏆</span>
                        <span x-show="!sidebarCollapsed" class="truncate">{{ __('Reportes y Reconocimientos') }}</span>
                    </a>
                @else
                    <div class="mx-3 my-2 px-3 py-2 rounded-xl bg-rose-600/90 text-[11px] font-extrabold text-white">
                        🔒 <span x-show="!sidebarCollapsed">{{ __('Examen en Progreso — Navegación bloqueada') }}</span>
                    </div>
                @endif

                @if(auth()->user()->isSoftwareOwner())
                    <a href="{{ route('admin.institutions') }}" wire:navigate title="{{ __('Instituciones & Pagos') }}"
                       class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold transition border-l-4 {{ request()->routeIs('admin.institutions') ? 'bg-slate-800 text-amber-300 border-amber-400 font-bold' : 'border-transparent text-amber-200/90 hover:bg-slate-800/60 hover:text-amber-200' }}">
                        <span class="text-base shrink-0">🏢</span>
                        <span x-show="!sidebarCollapsed" class="truncate">{{ __('Instituciones & Pagos') }}</span>
                    </a>
                @endif

                @if($canSeeAdminNav)
                    <div x-show="!sidebarCollapsed" class="px-4 pt-3 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                        {{ __('Administración') }}
                    </div>

                    <a href="{{ route('admin.categories') }}" wire:navigate title="{{ __('Categorías') }}"
                       class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold transition border-l-4 {{ request()->routeIs('admin.categories') ? 'bg-slate-800 text-white border-sky-400 font-bold' : 'border-transparent text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        <span class="text-base shrink-0">📁</span>
                        <span x-show="!sidebarCollapsed" class="truncate">{{ __('Categorías') }}</span>
                    </a>

                    <a href="{{ route('admin.courses') }}" wire:navigate title="{{ __('Administrar Cursos') }}"
                       class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold transition border-l-4 {{ request()->routeIs('admin.courses') ? 'bg-slate-800 text-white border-sky-400 font-bold' : 'border-transparent text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        <span class="text-base shrink-0">📚</span>
                        <span x-show="!sidebarCollapsed" class="truncate">{{ __('Administrar Cursos') }}</span>
                    </a>

                    <a href="{{ route('admin.quizzes') }}" wire:navigate title="{{ __('Exámenes') }}"
                       class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold transition border-l-4 {{ request()->routeIs('admin.quizzes') ? 'bg-slate-800 text-white border-sky-400 font-bold' : 'border-transparent text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        <span class="text-base shrink-0">📝</span>
                        <span x-show="!sidebarCollapsed" class="truncate">{{ __('Exámenes') }}</span>
                    </a>

                    <a href="{{ route('admin.quiz-payments') }}" wire:navigate title="{{ __('Pagos Exámenes') }}"
                       class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold transition border-l-4 {{ request()->routeIs('admin.quiz-payments') ? 'bg-slate-800 text-emerald-300 border-emerald-400 font-bold' : 'border-transparent text-emerald-300/90 hover:bg-slate-800/60 hover:text-emerald-200' }}">
                        <span class="text-base shrink-0">💳</span>
                        <span x-show="!sidebarCollapsed" class="truncate">{{ __('Pagos Exámenes') }}</span>
                    </a>

                    <a href="{{ route('admin.users') }}" wire:navigate title="{{ __('Usuarios & Alumnos') }}"
                       class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold transition border-l-4 {{ request()->routeIs('admin.users') ? 'bg-slate-800 text-white border-sky-400 font-bold' : 'border-transparent text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                        <span class="text-base shrink-0">👥</span>
                        <span x-show="!sidebarCollapsed" class="truncate">{{ __('Usuarios & Alumnos') }}</span>
                    </a>
                @endif
            </nav>

            <!-- Pie del Sidebar -->
            <div x-show="!sidebarCollapsed" class="p-3 border-t border-slate-800 text-[11px] text-slate-400 text-center shrink-0">
                {{ config('app.name', 'SynapEdu') }} • Campus LMS
            </div>
        </aside>

        <!-- Barra Superior Limpia cuando el Menú está a la Izquierda -->
        <div :class="sidebarCollapsed ? 'md:pl-20' : 'md:pl-64'" class="transition-all duration-200">
            <div class="h-16 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 px-4 sm:px-6 flex items-center justify-between gap-3 sticky top-0 z-30 shadow-sm">
                <div class="flex items-center gap-3">
                    <button type="button" @click="toggleSidebar()"
                        class="p-2 rounded-xl text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 transition"
                        title="{{ __('Mostrar / Ocultar Menú') }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    @if(auth()->user()->institution)
                        <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold {{ auth()->user()->institution->hasActiveService() ? 'bg-sky-50 text-sky-800 border border-sky-200' : 'bg-red-100 text-red-800 border border-red-300' }}">
                            🏫 {{ auth()->user()->institution->name }}
                        </span>
                    @elseif(auth()->user()->isSoftwareOwner())
                        <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                            👑 {{ __('Super Administrador') }}
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <!-- Selector Posición del Menú: Arriba vs Izquierda (AdminLTE) -->
                    <div class="hidden sm:inline-flex items-center rounded-xl bg-gray-100 dark:bg-slate-700/80 border border-gray-200 dark:border-slate-600 p-0.5 text-[11px] font-bold">
                        <button type="button" @click="setNavLayout('topbar')" title="{{ __('Menú Arriba') }}"
                            :class="navLayout === 'topbar' ? 'bg-white text-slate-900 shadow-sm' : 'text-gray-500 dark:text-gray-300 hover:text-gray-900'"
                            class="px-2 py-1 rounded-lg transition">⬒ {{ __('Arriba') }}</button>
                        <button type="button" @click="setNavLayout('sidebar')" title="{{ __('Menú Izquierda') }}"
                            :class="navLayout === 'sidebar' ? 'bg-sky-600 text-white shadow-sm' : 'text-gray-500 dark:text-gray-300 hover:text-gray-900'"
                            class="px-2 py-1 rounded-lg transition">◧ {{ __('Izquierda') }}</button>
                    </div>

                    <!-- Selector de Tema -->
                    <div x-data="{ theme: localStorage.getItem('appsquiz_theme') || 'system' }"
                         x-on:theme-changed.window="theme = $event.detail"
                         class="inline-flex items-center rounded-xl bg-gray-100 dark:bg-slate-700/80 border border-gray-200 dark:border-slate-600 p-0.5 text-xs">
                        <button type="button" @click="window.setAppTheme('light')" title="{{ __('Claro') }}"
                            :class="theme === 'light' ? 'bg-white text-amber-600 shadow-sm font-bold' : 'text-gray-500 dark:text-gray-300'"
                            class="px-2 py-1 rounded-lg transition">☀️</button>
                        <button type="button" @click="window.setAppTheme('dark')" title="{{ __('Oscuro') }}"
                            :class="theme === 'dark' ? 'bg-indigo-600 text-white shadow-sm font-bold' : 'text-gray-500 dark:text-gray-300'"
                            class="px-2 py-1 rounded-lg transition">🌙</button>
                        <button type="button" @click="window.setAppTheme('system')" title="{{ __('Sistema') }}"
                            :class="theme === 'system' ? 'bg-slate-800 text-white dark:bg-slate-500 shadow-sm font-bold' : 'text-gray-500 dark:text-gray-300'"
                            class="px-2 py-1 rounded-lg transition">💻</button>
                    </div>

                    <!-- Selector Multi-Idioma (EXCLUSIVO Administradores) -->
                    @if($isAdminOrOwner)
                        <div x-data="{ openLang: false }" class="relative">
                            <button type="button" @click="openLang = !openLang" @click.away="openLang = false"
                                title="{{ __('Idioma') }}"
                                class="inline-flex items-center gap-1 rounded-xl bg-gray-100 dark:bg-slate-700/80 border border-gray-200 dark:border-slate-600 px-2.5 py-1.5 text-xs font-extrabold text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-slate-600 transition">
                                <span>{{ $navLocales[$currentLocale]['flag'] ?? '🌐' }}</span>
                                <span>{{ $navLocales[$currentLocale]['short'] ?? strtoupper($currentLocale) }}</span>
                                <span class="text-[10px]">▾</span>
                            </button>
                            <div x-show="openLang" x-cloak
                                class="absolute right-0 mt-1.5 w-44 rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 shadow-xl py-1 z-50">
                                <div class="px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-gray-400 border-b border-gray-100 dark:border-slate-700">
                                    🌐 {{ __('Idioma') }}
                                </div>
                                @foreach($navLocales as $langCode => $langMeta)
                                    <a href="{{ route('locale.switch', $langCode) }}"
                                        class="flex items-center justify-between px-3 py-2 text-xs font-semibold transition {{ $currentLocale === $langCode ? 'bg-sky-50 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300 font-extrabold' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-700' }}">
                                        <span>{{ $langMeta['flag'] }} {{ $langMeta['name'] }}</span>
                                        @if($currentLocale === $langCode) <span class="text-sky-600 dark:text-sky-300">✓</span> @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Perfil Dropdown -->
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-gray-200 dark:border-slate-600 text-xs font-bold rounded-xl text-gray-700 dark:text-gray-200 bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-700 transition">
                                <span class="max-w-[130px] truncate" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></span>
                                <svg class="fill-current h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile')" wire:navigate>{{ __('Profile') }}</x-dropdown-link>
                            <button wire:click="logout" class="w-full text-start">
                                <x-dropdown-link>{{ __('Log Out') }}</x-dropdown-link>
                            </button>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>
        </div>
    </div>

    {{-- ================================================================================ --}}
    {{-- OPCIÓN 2: MENÚ SUPERIOR CLÁSICO Y LIMPIO (navLayout === 'topbar')                 --}}
    {{-- ================================================================================ --}}
    <nav x-show="navLayout === 'topbar'" x-cloak x-data="{ open: false }"
         class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 shadow-sm sticky top-0 z-40">
        <!-- Fila 1: Marca, Institución y Controles de Usuario -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-14 items-center gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <!-- Logo -->
                    <div class="shrink-0 flex items-center">
                        @if($lockNavForStudent)
                            <span class="flex items-center gap-2 cursor-default">
                                @if(auth()->user()->institution && auth()->user()->institution->logo_path)
                                    <img src="{{ auth()->user()->institution->logo_path }}" alt="Logo" class="block h-8 w-auto max-w-[120px] object-contain rounded" />
                                @else
                                    <img src="{{ asset('images/logo-appsquiz.png') }}" alt="{{ config('app.name', 'SynapEdu') }}" class="block h-8 w-auto object-contain" />
                                @endif
                                <span class="text-sm font-extrabold text-[#0b2545] dark:text-white">{{ config('app.name', 'SynapEdu') }}</span>
                            </span>
                        @else
                            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2">
                                @if(auth()->user()->institution && auth()->user()->institution->logo_path)
                                    <img src="{{ auth()->user()->institution->logo_path }}" alt="Logo" class="block h-8 w-auto max-w-[120px] object-contain rounded" />
                                @else
                                    <img src="{{ asset('images/logo-appsquiz.png') }}" alt="{{ config('app.name', 'SynapEdu') }}" class="block h-8 w-auto object-contain" />
                                @endif
                                <span class="text-sm font-extrabold text-[#0b2545] dark:text-white">{{ config('app.name', 'SynapEdu') }}</span>
                            </a>
                        @endif
                    </div>

                    @if(auth()->user()->institution)
                        <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold truncate max-w-[240px] {{ auth()->user()->institution->hasActiveService() ? 'bg-indigo-50 text-indigo-800 border border-indigo-200' : 'bg-red-100 text-red-800 border border-red-300' }}">
                            🏫 {{ auth()->user()->institution->name }}
                        </span>
                    @elseif(auth()->user()->isSoftwareOwner())
                        <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                            👑 {{ __('Super Administrador') }}
                        </span>
                    @endif
                </div>

                <!-- Controles Derechos -->
                <div class="hidden sm:flex sm:items-center gap-2 shrink-0">
                    <!-- Selector Posición del Menú: Arriba vs Izquierda (AdminLTE) -->
                    <div class="inline-flex items-center rounded-xl bg-gray-100 dark:bg-slate-700/80 border border-gray-200 dark:border-slate-600 p-0.5 text-[11px] font-bold">
                        <button type="button" @click="setNavLayout('topbar')" title="{{ __('Menú Arriba') }}"
                            :class="navLayout === 'topbar' ? 'bg-sky-600 text-white shadow-sm' : 'text-gray-500 dark:text-gray-300 hover:text-gray-900'"
                            class="px-2 py-1 rounded-lg transition">⬒ {{ __('Arriba') }}</button>
                        <button type="button" @click="setNavLayout('sidebar')" title="{{ __('Menú Izquierda') }}"
                            :class="navLayout === 'sidebar' ? 'bg-white text-slate-900 shadow-sm' : 'text-gray-500 dark:text-gray-300 hover:text-gray-900'"
                            class="px-2 py-1 rounded-lg transition">◧ {{ __('Izquierda') }}</button>
                    </div>

                    <!-- Selector de Tema -->
                    <div x-data="{ theme: localStorage.getItem('appsquiz_theme') || 'system' }"
                         x-on:theme-changed.window="theme = $event.detail"
                         class="inline-flex items-center rounded-xl bg-gray-100 dark:bg-slate-700/80 border border-gray-200 dark:border-slate-600 p-0.5 text-xs">
                        <button type="button" @click="window.setAppTheme('light')" title="{{ __('Claro') }}"
                            :class="theme === 'light' ? 'bg-white text-amber-600 shadow-sm font-bold' : 'text-gray-500 dark:text-gray-300'"
                            class="px-2 py-1 rounded-lg transition">☀️</button>
                        <button type="button" @click="window.setAppTheme('dark')" title="{{ __('Oscuro') }}"
                            :class="theme === 'dark' ? 'bg-indigo-600 text-white shadow-sm font-bold' : 'text-gray-500 dark:text-gray-300'"
                            class="px-2 py-1 rounded-lg transition">🌙</button>
                        <button type="button" @click="window.setAppTheme('system')" title="{{ __('Sistema') }}"
                            :class="theme === 'system' ? 'bg-slate-800 text-white dark:bg-slate-500 shadow-sm font-bold' : 'text-gray-500 dark:text-gray-300'"
                            class="px-2 py-1 rounded-lg transition">💻</button>
                    </div>

                    <!-- Selector Multi-Idioma (EXCLUSIVO Administradores) -->
                    @if($isAdminOrOwner)
                        <div x-data="{ openLang: false }" class="relative">
                            <button type="button" @click="openLang = !openLang" @click.away="openLang = false"
                                title="{{ __('Idioma') }}"
                                class="inline-flex items-center gap-1 rounded-xl bg-gray-100 dark:bg-slate-700/80 border border-gray-200 dark:border-slate-600 px-2.5 py-1.5 text-xs font-extrabold text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-slate-600 transition">
                                <span>{{ $navLocales[$currentLocale]['flag'] ?? '🌐' }}</span>
                                <span>{{ $navLocales[$currentLocale]['short'] ?? strtoupper($currentLocale) }}</span>
                                <span class="text-[10px]">▾</span>
                            </button>
                            <div x-show="openLang" x-cloak
                                class="absolute right-0 mt-1.5 w-44 rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 shadow-xl py-1 z-50">
                                <div class="px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-gray-400 border-b border-gray-100 dark:border-slate-700">
                                    🌐 {{ __('Idioma') }}
                                </div>
                                @foreach($navLocales as $langCode => $langMeta)
                                    <a href="{{ route('locale.switch', $langCode) }}"
                                        class="flex items-center justify-between px-3 py-2 text-xs font-semibold transition {{ $currentLocale === $langCode ? 'bg-sky-50 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300 font-extrabold' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-700' }}">
                                        <span>{{ $langMeta['flag'] }} {{ $langMeta['name'] }}</span>
                                        @if($currentLocale === $langCode) <span class="text-sky-600 dark:text-sky-300">✓</span> @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-2 px-2.5 py-1.5 border border-transparent text-xs font-bold leading-4 rounded-xl text-gray-700 dark:text-gray-200 bg-gray-50 dark:bg-gray-700/60 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none transition">
                                @if($navUser->avatar_path)
                                    <img src="{{ $navUser->avatar_path }}" alt="{{ $navUser->name }}" class="h-6 w-6 rounded-full object-cover border border-sky-400">
                                @elseif($navUser->avatar_preset && isset($navPresets[$navUser->avatar_preset]))
                                    <span class="h-6 w-6 rounded-full bg-gradient-to-br {{ $navPresets[$navUser->avatar_preset]['bg'] }} text-white text-xs flex items-center justify-center">{{ $navPresets[$navUser->avatar_preset]['emoji'] }}</span>
                                @endif
                                <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name" class="max-w-[150px] truncate"></div>
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile')" wire:navigate>{{ __('Profile') }}</x-dropdown-link>
                            <button wire:click="logout" class="w-full text-start">
                                <x-dropdown-link>{{ __('Log Out') }}</x-dropdown-link>
                            </button>
                        </x-slot>
                    </x-dropdown>
                </div>

                <!-- Hamburger Móvil -->
                <div class="-me-2 flex items-center sm:hidden">
                    <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none transition">
                        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Fila 2: Enlaces Horizontales Limpios y sin superposición -->
        <div class="hidden sm:block border-t border-gray-100 dark:border-gray-700 bg-slate-50/90 dark:bg-gray-900/40">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-1.5 overflow-x-auto py-1.5 no-scrollbar">
                    @if(!$isStudentInQuiz)
                        <a href="{{ route('dashboard') }}" wire:navigate
                           class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-200/70 dark:hover:bg-gray-700' }}">
                            🏠 {{ __('Área Personal') }}
                        </a>
                        <a href="{{ route('student.reports') }}" wire:navigate
                           class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition {{ request()->routeIs('student.reports*') ? 'bg-amber-500 text-white shadow-sm' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-200/70 dark:hover:bg-gray-700' }}">
                            🏆 {{ __('Reportes y Reconocimientos') }}
                        </a>
                    @else
                        <span class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 border border-rose-200 text-xs font-extrabold text-rose-700">
                            🔒 {{ __('Examen en Progreso — Navegación bloqueada') }}
                        </span>
                    @endif

                    @if(auth()->user()->isSoftwareOwner())
                        <a href="{{ route('admin.institutions') }}" wire:navigate
                           class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-extrabold transition {{ request()->routeIs('admin.institutions') ? 'bg-indigo-600 text-white shadow-sm' : 'text-indigo-700 dark:text-amber-300 hover:bg-indigo-50 dark:hover:bg-gray-700' }}">
                            🏢 {{ __('Instituciones & Pagos') }}
                        </a>
                    @endif

                    @if($canSeeAdminNav)
                        <a href="{{ route('admin.categories') }}" wire:navigate
                           class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.categories') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-200/70 dark:hover:bg-gray-700' }}">
                            📁 {{ __('Categorías') }}
                        </a>
                        <a href="{{ route('admin.courses') }}" wire:navigate
                           class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.courses') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-200/70 dark:hover:bg-gray-700' }}">
                            📚 {{ __('Administrar Cursos') }}
                        </a>
                        <a href="{{ route('admin.quizzes') }}" wire:navigate
                           class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.quizzes') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-200/70 dark:hover:bg-gray-700' }}">
                            📝 {{ __('Exámenes') }}
                        </a>
                        <a href="{{ route('admin.quiz-payments') }}" wire:navigate
                           class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.quiz-payments') ? 'bg-emerald-600 text-white shadow-sm' : 'text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-gray-700' }}">
                            💳 {{ __('Pagos Exámenes') }}
                        </a>
                        <a href="{{ route('admin.users') }}" wire:navigate
                           class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.users') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-200/70 dark:hover:bg-gray-700' }}">
                            👥 {{ __('Usuarios & Alumnos') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Menú Móvil Topbar -->
        <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
            <div class="pt-2 pb-3 space-y-1">
                @if(!$isStudentInQuiz)
                    <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" wire:navigate>{{ __('Área Personal') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('student.reports')" :active="request()->routeIs('student.reports*')" wire:navigate>🏆 {{ __('Reportes y Reconocimientos') }}</x-responsive-nav-link>
                @endif
                @if(auth()->user()->isSoftwareOwner())
                    <x-responsive-nav-link :href="route('admin.institutions')" :active="request()->routeIs('admin.institutions')" wire:navigate>🏢 {{ __('Instituciones & Pagos') }}</x-responsive-nav-link>
                @endif
                @if($canSeeAdminNav)
                    <x-responsive-nav-link :href="route('admin.categories')" :active="request()->routeIs('admin.categories')" wire:navigate>{{ __('Categorías') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.courses')" :active="request()->routeIs('admin.courses')" wire:navigate>{{ __('Administrar Cursos') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.quizzes')" :active="request()->routeIs('admin.quizzes')" wire:navigate>{{ __('Exámenes') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.quiz-payments')" :active="request()->routeIs('admin.quiz-payments')" wire:navigate>💳 {{ __('Pagos Exámenes') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.users')" :active="request()->routeIs('admin.users')" wire:navigate>{{ __('Usuarios & Alumnos') }}</x-responsive-nav-link>
                @endif
            </div>
        </div>
    </nav>
</div>
