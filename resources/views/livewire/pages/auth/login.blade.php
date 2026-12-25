<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        $user = \Illuminate\Support\Facades\Auth::user();

        if ($user && $user->hasTwoFactorEnabled()) {
            \Illuminate\Support\Facades\Auth::logout();
            Session::put('two_factor_user_id', $user->id);
            Session::put('two_factor_remember', (bool) $this->form->remember);

            $this->redirect(route('two-factor.challenge', absolute: false), navigate: true);
            return;
        }

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="space-y-6">
    <div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-sky-800 dark:text-sky-300">
            🔐 Acceso Seguro
        </span>
        <h2 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
            Bienvenido de nuevo
        </h2>
        <p class="mt-1 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
            Ingresa con tu usuario institucional o correo electrónico para continuar.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-2" :status="session('status')" />

    <form wire:submit="login" class="space-y-5">
        <!-- Usuario o Correo Electrónico -->
        <div>
            <label for="email" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                {{ __('Usuario o Correo Electrónico') }}
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    👤
                </span>
                <input wire:model="form.email" id="email" type="text" name="email"
                    placeholder="Ej: juan.perez o correo@institucion.edu"
                    required autofocus autocomplete="username"
                    class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800 pl-10 pr-4 py-2.5 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:border-sky-600 focus:bg-white focus:ring-sky-600 transition" />
            </div>
            <x-input-error :messages="$errors->get('form.email')" class="mt-1.5" />
        </div>

        <!-- Contraseña con botón mostrar/ocultar -->
        <div x-data="{ showPass: false }">
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                    {{ __('Contraseña') }}
                </label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-bold text-sky-700 dark:text-sky-400 hover:underline"
                       href="{{ route('password.request') }}" wire:navigate>
                        {{ __('¿Olvidaste tu contraseña?') }}
                    </a>
                @endif
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    🔒
                </span>
                <input wire:model="form.password" id="password" name="password"
                    :type="showPass ? 'text' : 'password'"
                    placeholder="••••••••"
                    required autocomplete="current-password"
                    class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800 pl-10 pr-11 py-2.5 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:border-sky-600 focus:bg-white focus:ring-sky-600 transition" />
                <button type="button" @click="showPass = !showPass"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 text-sm"
                    title="Mostrar / ocultar contraseña">
                    <span x-text="showPass ? '🙈' : '👁️'"></span>
                </button>
            </div>
            <x-input-error :messages="$errors->get('form.password')" class="mt-1.5" />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center justify-between">
            <label for="remember" class="inline-flex items-center cursor-pointer select-none">
                <input wire:model="form.remember" id="remember" type="checkbox" name="remember"
                    class="h-4 w-4 rounded border-slate-300 dark:border-slate-700 text-sky-600 focus:ring-sky-600">
                <span class="ms-2 text-xs font-semibold text-slate-600 dark:text-slate-400">{{ __('Recordar mi sesión') }}</span>
            </label>
        </div>

        <!-- Botón de Ingreso -->
        <button type="submit"
            wire:loading.attr="disabled"
            class="w-full flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#0b2545] via-[#123c73] to-[#0284c7] hover:brightness-110 disabled:opacity-60 px-5 py-3 text-sm font-extrabold text-white shadow-lg shadow-sky-900/20 transition">
            <span wire:loading.remove>🚀 {{ __('Ingresar al Aula Virtual') }} →</span>
            <span wire:loading>⏳ {{ __('Verificando credenciales...') }}</span>
        </button>
    </form>
</div>
