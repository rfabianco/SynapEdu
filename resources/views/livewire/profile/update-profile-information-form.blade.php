<?php

use App\Models\User;
use App\Support\InstitutionStorageManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public ?string $avatarPath = null;
    public ?string $avatarPreset = null;
    public $avatarUpload = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email ?? '';
        $this->avatarPath = $user->avatar_path;
        $this->avatarPreset = $user->avatar_preset;
    }

    public function selectAvatarPreset(string $key): void
    {
        if (!array_key_exists($key, User::avatarPresets())) {
            return;
        }
        $this->avatarPreset = $key;
        $this->avatarUpload = null;
        $this->avatarPath = null;
    }

    public function removeAvatar(): void
    {
        $this->avatarUpload = null;
        $this->avatarPath = null;
        $this->avatarPreset = null;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'avatarUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ]);

        if ($this->avatarUpload) {
            $folder = InstitutionStorageManager::baseFolder(null, $user->institution_id) . '/avatars';
            $stored = $this->avatarUpload->store($folder, 'public');
            $this->avatarPath = '/storage/' . $stored;
            $this->avatarPreset = null;
            $this->avatarUpload = null;
        }

        $user->fill([
            'name'          => $validated['name'],
            'email'         => $validated['email'] ?: null,
            'avatar_path'   => $this->avatarPath,
            'avatar_preset' => $this->avatarPreset,
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form wire:submit="updateProfileInformation" class="mt-6 space-y-6">
        {{-- FOTO DE PERFIL O AVATAR PERSONALIZADO (ESTUDIANTE Y ADMIN) --}}
        @php $presets = \App\Models\User::avatarPresets(); @endphp
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 dark:border-indigo-800 dark:bg-indigo-950/20 p-4 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="shrink-0">
                    @if($avatarUpload)
                        <img src="{{ $avatarUpload->temporaryUrl() }}" alt="Avatar" class="h-16 w-16 rounded-full object-cover border-2 border-indigo-400 shadow">
                    @elseif($avatarPath)
                        <img src="{{ $avatarPath }}" alt="Avatar" class="h-16 w-16 rounded-full object-cover border-2 border-indigo-400 shadow">
                    @elseif($avatarPreset && isset($presets[$avatarPreset]))
                        <div class="h-16 w-16 rounded-full bg-gradient-to-br {{ $presets[$avatarPreset]['bg'] }} flex items-center justify-center text-3xl shadow border-2 border-white">
                            {{ $presets[$avatarPreset]['emoji'] }}
                        </div>
                    @else
                        <div class="h-16 w-16 rounded-full bg-sky-600 text-white font-extrabold text-xl flex items-center justify-center shadow">
                            {{ strtoupper(substr($name ?: 'U', 0, 2)) }}
                        </div>
                    @endif
                </div>
                <div class="flex-1 space-y-2">
                    <label class="block text-xs font-extrabold text-indigo-950 dark:text-indigo-200">
                        📸 {{ __('Foto de Perfil o Avatar') }}
                    </label>
                    <input type="file" wire:model="avatarUpload" accept="image/jpeg,image/png,image/webp,image/gif"
                        class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                    @error('avatarUpload') <span class="text-xs text-red-600 block">{{ $message }}</span> @enderror
                    @if($avatarPath || $avatarPreset || $avatarUpload)
                        <button type="button" wire:click="removeAvatar" class="text-[11px] font-bold text-red-600 hover:underline">
                            🗑️ {{ __('Quitar foto / avatar') }}
                        </button>
                    @endif
                </div>
            </div>

            <div>
                <div class="text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-2">
                    ✨ {{ __('O elige un Avatar:') }}
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($presets as $key => $meta)
                        <button type="button" wire:click="selectAvatarPreset('{{ $key }}')"
                            class="h-10 w-10 rounded-full bg-gradient-to-br {{ $meta['bg'] }} flex items-center justify-center text-lg shadow transition hover:scale-110 {{ $avatarPreset === $key ? 'ring-4 ring-indigo-500 scale-110' : 'opacity-85 hover:opacity-100' }}">
                            {{ $meta['emoji'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" name="name" type="text" class="mt-1 block w-full" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" name="email" type="email" class="mt-1 block w-full" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800 dark:text-gray-200">
                        {{ __('Your email address is unverified.') }}

                        <button wire:click.prevent="sendVerification" class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600 dark:text-green-400">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            <x-action-message class="me-3" on="profile-updated">
                {{ __('Saved.') }}
            </x-action-message>
        </div>
    </form>
</section>
