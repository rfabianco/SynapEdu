<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Evaluación en Línea') }}
            </h2>
            @if(auth()->user()->hasRole(['super_admin', 'admin', 'teacher', 'manager']))
                <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">
                    ← Volver al Tablero
                </a>
            @else
                <span class="text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1 rounded-full">
                    🔒 Evaluación en curso
                </span>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <livewire:quiz-take :quiz-id="$quizId" />
        </div>
    </div>
</x-app-layout>

