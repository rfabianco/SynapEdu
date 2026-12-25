<?php

use App\Support\TotpAuthenticator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Livewire\Volt\Component;

new class extends Component
{
    public bool $isEnabled = false;
    public bool $isConfiguring = false;
    public string $pendingSecret = '';
    public string $otpAuthUri = '';
    public string $confirmationCode = '';
    public array $recoveryCodes = [];
    public bool $showRecoveryCodes = false;
    public string $disablePassword = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->isEnabled = $user->hasTwoFactorEnabled();
        if ($this->isEnabled) {
            $this->recoveryCodes = $user->getDecryptedRecoveryCodes();
        }
    }

    public function startSetup(): void
    {
        $user = Auth::user();
        $secret = TotpAuthenticator::generateSecret(16);
        $this->pendingSecret = $secret;
        $accountLabel = $user->email ?: ($user->username ?: $user->name);
        $this->otpAuthUri = TotpAuthenticator::getOtpAuthUri(config('app.name', 'AppsQuiz'), $accountLabel, $secret);
        $this->confirmationCode = '';
        $this->isConfiguring = true;
    }

    public function cancelSetup(): void
    {
        $this->isConfiguring = false;
        $this->pendingSecret = '';
        $this->otpAuthUri = '';
        $this->confirmationCode = '';
        $this->resetErrorBag();
    }

    public function confirmTwoFactor(): void
    {
        $this->validate([
            'confirmationCode' => ['required', 'string', 'min:6', 'max:8'],
        ]);

        if (!TotpAuthenticator::verifyCode($this->pendingSecret, $this->confirmationCode)) {
            $this->addError('confirmationCode', 'El código de 6 dígitos no es válido o ha expirado. Verifica tu app autenticadora.');
            return;
        }

        $codes = TotpAuthenticator::generateRecoveryCodes(8);
        $user = Auth::user();
        $user->forceFill([
            'two_factor_secret'         => Crypt::encryptString($this->pendingSecret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($codes)),
            'two_factor_confirmed_at'   => now(),
        ])->save();

        $this->isEnabled = true;
        $this->isConfiguring = false;
        $this->recoveryCodes = $codes;
        $this->showRecoveryCodes = true;
        $this->pendingSecret = '';
        $this->confirmationCode = '';
        session()->flash('two_factor_status', '🛡️ Autenticación de 2 Factores (2FA) activada correctamente. Guarda tus códigos de recuperación.');
    }

    public function regenerateRecoveryCodes(): void
    {
        $user = Auth::user();
        if (!$user->hasTwoFactorEnabled()) {
            return;
        }
        $codes = TotpAuthenticator::generateRecoveryCodes(8);
        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($codes)),
        ])->save();
        $this->recoveryCodes = $codes;
        $this->showRecoveryCodes = true;
        session()->flash('two_factor_status', '🔄 Se generaron 8 nuevos códigos de recuperación. Los anteriores quedaron invalidados.');
    }

    public function disableTwoFactor(): void
    {
        $this->validate([
            'disablePassword' => ['required', 'string', 'current_password'],
        ]);

        $user = Auth::user();
        $user->forceFill([
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at'   => null,
        ])->save();

        $this->isEnabled = false;
        $this->isConfiguring = false;
        $this->recoveryCodes = [];
        $this->showRecoveryCodes = false;
        $this->disablePassword = '';
        session()->flash('two_factor_status', '🔓 La autenticación de 2 factores ha sido desactivada.');
    }
}; ?>

<section class="space-y-5">
    <header>
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-extrabold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                <span>🛡️</span> {{ __('Autenticación de Dos Factores (2FA)') }}
            </h2>
            @if($isEnabled)
                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                    ✅ Activa
                </span>
            @else
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600 border border-gray-300">
                    ○ Desactivada
                </span>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Añade una capa adicional de seguridad a tu cuenta solicitando un código temporal de 6 dígitos (Google Authenticator, Microsoft Authenticator o Authy) al iniciar sesión.
        </p>
    </header>

    @if(session()->has('two_factor_status'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs font-bold text-emerald-800">
            {{ session('two_factor_status') }}
        </div>
    @endif

    @if(!$isEnabled && !$isConfiguring)
        <button type="button" wire:click="startSetup"
            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-5 py-2.5 text-xs font-extrabold text-white shadow transition">
            🔐 Activar Autenticación de 2 Factores (2FA)
        </button>
    @endif

    @if($isConfiguring)
        <div class="rounded-2xl border-2 border-indigo-200 bg-indigo-50/50 dark:bg-slate-900/60 p-5 space-y-4">
            <h3 class="text-sm font-extrabold text-indigo-900 dark:text-indigo-200">
                Paso 1: Escanea el código QR o ingresa la clave manual en tu app autenticadora
            </h3>

            <div class="flex flex-col sm:flex-row items-center gap-5">
                <div class="p-3 bg-white keep-light rounded-2xl shadow border border-gray-200 shrink-0">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($otpAuthUri) }}"
                         alt="Código QR 2FA" class="w-44 h-44">
                </div>
                <div class="space-y-2 text-xs text-gray-700 dark:text-gray-300 flex-1">
                    <p>Abre <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong> o <strong>Authy</strong>, selecciona <em>"Añadir cuenta"</em> y escanea este QR.</p>
                    <div>
                        <span class="block font-bold text-gray-500 uppercase text-[10px]">Clave secreta manual (Base32):</span>
                        <code class="mt-1 inline-block px-3 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-indigo-200 font-mono text-sm font-extrabold tracking-widest text-indigo-700 dark:text-indigo-300 select-all">
                            {{ $pendingSecret }}
                        </code>
                    </div>
                </div>
            </div>

            <form wire:submit="confirmTwoFactor" class="pt-3 border-t border-indigo-200/70 space-y-3">
                <label class="block text-xs font-extrabold text-gray-800 dark:text-gray-200">
                    Paso 2: Ingresa el código de 6 dígitos que muestra tu aplicación *
                </label>
                <div class="flex flex-wrap items-center gap-3">
                    <input type="text" wire:model="confirmationCode" maxlength="6" inputmode="numeric" autocomplete="one-time-code"
                        placeholder="000000"
                        class="w-44 rounded-xl border-gray-300 text-center font-mono text-lg font-extrabold tracking-widest">
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow transition">
                        ✅ Confirmar y Activar 2FA
                    </button>
                    <button type="button" wire:click="cancelSetup"
                        class="px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 text-xs font-bold hover:bg-gray-100 transition">
                        Cancelar
                    </button>
                </div>
                @error('confirmationCode')
                    <span class="block text-xs font-bold text-red-600">{{ $message }}</span>
                @enderror
            </form>
        </div>
    @endif

    @if($isEnabled)
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" wire:click="$toggle('showRecoveryCodes')"
                    class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold border border-gray-200 transition">
                    {{ $showRecoveryCodes ? '🙈 Ocultar Códigos de Recuperación' : '🔑 Ver Códigos de Recuperación' }}
                </button>
                <button type="button" wire:click="regenerateRecoveryCodes"
                    class="px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold border border-indigo-200 transition">
                    🔄 Regenerar Códigos
                </button>
            </div>

            @if($showRecoveryCodes && !empty($recoveryCodes))
                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 space-y-2">
                    <div class="text-xs font-extrabold text-amber-900">
                        ⚠️ Guarda estos códigos de recuperación en un lugar seguro (cada uno sirve una sola vez si pierdes tu celular):
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
                        @foreach($recoveryCodes as $rc)
                            <code class="px-2.5 py-1.5 rounded-lg bg-white keep-light border border-amber-200 text-center font-mono text-xs font-extrabold text-slate-800">
                                {{ $rc }}
                            </code>
                        @endforeach
                    </div>
                </div>
            @endif

            <form wire:submit="disableTwoFactor" class="pt-4 border-t border-gray-100 dark:border-gray-700 space-y-2">
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                    Para desactivar 2FA, confirma tu contraseña actual:
                </label>
                <div class="flex flex-wrap items-center gap-2.5">
                    <input type="password" wire:model="disablePassword" placeholder="Tu contraseña actual"
                        class="w-64 rounded-xl border-gray-300 text-xs">
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow transition">
                        🔓 Desactivar 2FA
                    </button>
                </div>
                @error('disablePassword')
                    <span class="block text-xs font-bold text-red-600">{{ $message }}</span>
                @enderror
            </form>
        </div>
    @endif
</section>
