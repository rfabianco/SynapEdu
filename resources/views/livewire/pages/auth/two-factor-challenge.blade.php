<?php

use App\Models\User;
use App\Support\TotpAuthenticator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $code = '';
    public bool $usingRecoveryCode = false;

    public function mount(): void
    {
        if (!Session::has('two_factor_user_id')) {
            $this->redirect(route('login', absolute: false), navigate: true);
        }
    }

    public function verify(): void
    {
        $userId = Session::get('two_factor_user_id');
        $remember = (bool) Session::get('two_factor_remember', false);
        $user = $userId ? User::find($userId) : null;

        if (!$user || !$user->hasTwoFactorEnabled()) {
            Session::forget(['two_factor_user_id', 'two_factor_remember']);
            $this->redirect(route('login', absolute: false), navigate: true);
            return;
        }

        $throttleKey = 'two-factor:' . $user->id . '|' . request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('code', "Demasiados intentos fallidos. Espera {$seconds} segundos e intenta de nuevo.");
            return;
        }

        $input = strtoupper(trim($this->code));
        if ($input === '') {
            $this->addError('code', 'Ingresa el código de verificación.');
            return;
        }

        $valid = false;

        if ($this->usingRecoveryCode) {
            $codes = $user->getDecryptedRecoveryCodes();
            $idx = array_search($input, $codes, true);
            if ($idx !== false) {
                $valid = true;
                unset($codes[$idx]);
                $user->forceFill([
                    'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_values($codes))),
                ])->save();
            }
        } else {
            $secret = $user->getDecryptedTwoFactorSecret();
            if ($secret && TotpAuthenticator::verifyCode($secret, $input)) {
                $valid = true;
            }
        }

        if (!$valid) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('code', $this->usingRecoveryCode
                ? 'Código de recuperación inválido o ya utilizado.'
                : 'Código de 6 dígitos incorrecto o expirado.');
            return;
        }

        RateLimiter::clear($throttleKey);
        Session::forget(['two_factor_user_id', 'two_factor_remember']);
        Auth::login($user, $remember);
        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    public function toggleRecoveryMode(): void
    {
        $this->usingRecoveryCode = !$this->usingRecoveryCode;
        $this->code = '';
        $this->resetErrorBag();
    }
}; ?>

<div class="space-y-5">
    <div class="text-center">
        <div class="mx-auto w-14 h-14 rounded-2xl bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 flex items-center justify-center text-3xl mb-3">
            🛡️
        </div>
        <h2 class="text-xl font-extrabold text-gray-900 dark:text-white">
            Verificación en Dos Pasos (2FA)
        </h2>
        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
            @if($usingRecoveryCode)
                Ingresa uno de tus códigos de recuperación de respaldo (ej. ABCD-1234).
            @else
                Ingresa el código temporal de 6 dígitos generado por tu aplicación autenticadora.
            @endif
        </p>
    </div>

    <form wire:submit="verify" class="space-y-4">
        <div>
            <x-input-label for="code" :value="$usingRecoveryCode ? 'Código de Recuperación' : 'Código de 6 Dígitos'" />
            <x-text-input wire:model="code" id="code" name="code" type="text"
                class="block mt-1 w-full text-center font-mono text-lg font-extrabold tracking-widest uppercase"
                :placeholder="$usingRecoveryCode ? 'XXXX-XXXX' : '000000'"
                required autofocus autocomplete="one-time-code" />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between pt-2">
            <button type="button" wire:click="toggleRecoveryMode"
                class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                {{ $usingRecoveryCode ? 'Usar código de 6 dígitos' : 'Usar código de recuperación' }}
            </button>

            <x-primary-button>
                ✅ Verificar e Ingresar
            </x-primary-button>
        </div>
    </form>

    <div class="pt-3 border-t border-gray-100 dark:border-gray-700 text-center">
        <a href="{{ route('login') }}" class="text-xs text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 underline">
            ← Volver al inicio de sesión
        </a>
    </div>
</div>
