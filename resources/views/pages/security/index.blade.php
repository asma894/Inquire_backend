@extends('layouts.app')

@section('content')

<div class="mx-auto max-w-3xl">

    <div class="mb-5">
        <h1 class="text-xl font-bold text-gray-800 dark:text-white">Security Settings</h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Control the account-lockout policy applied when users repeatedly fail to sign in.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-400">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-400">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('security.update') }}"
          x-data="{ enabled: {{ $settings->lockout_enabled ? 'true' : 'false' }}, type: '{{ $settings->lockout_type }}' }"
          class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6 space-y-6">
        @csrf
        @method('PATCH')

        {{-- Master switch --}}
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-semibold text-gray-800 dark:text-white">Enable account lockout</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">When off, failed logins are rejected but accounts are never locked.</p>
            </div>
            <label class="relative inline-flex cursor-pointer items-center">
                <input type="checkbox" name="lockout_enabled" value="1" class="peer sr-only"
                       x-model="enabled" {{ $settings->lockout_enabled ? 'checked' : '' }}>
                <div class="h-6 w-11 rounded-full bg-gray-300 peer-checked:bg-brand-500 transition dark:bg-gray-600
                            after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full
                            after:bg-white after:transition-all peer-checked:after:translate-x-5"></div>
            </label>
        </div>

        <div class="border-t border-gray-100 dark:border-gray-700"></div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2" :class="enabled ? '' : 'opacity-50 pointer-events-none'">

            {{-- Max attempts --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Max failed attempts</label>
                <input type="number" name="max_attempts" min="1" max="20" value="{{ old('max_attempts', $settings->max_attempts) }}"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-transparent px-3 py-2 text-sm text-gray-800 dark:text-white focus:border-brand-500 focus:outline-none">
                <p class="mt-1 text-xs text-gray-400">Failures allowed before the account is locked.</p>
            </div>

            {{-- Window --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Detection window (minutes)</label>
                <input type="number" name="window_minutes" min="1" max="1440" value="{{ old('window_minutes', $settings->window_minutes) }}"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-transparent px-3 py-2 text-sm text-gray-800 dark:text-white focus:border-brand-500 focus:outline-none">
                <p class="mt-1 text-xs text-gray-400">Only failures within this rolling window are counted.</p>
            </div>

            {{-- Warn after --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Warn admin after</label>
                <input type="number" name="warn_after_attempts" min="1" max="20" value="{{ old('warn_after_attempts', $settings->warn_after_attempts) }}"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-transparent px-3 py-2 text-sm text-gray-800 dark:text-white focus:border-brand-500 focus:outline-none">
                <p class="mt-1 text-xs text-gray-400">Send a notification once this many failures occur.</p>
            </div>

            {{-- Lockout type --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Lockout type</label>
                <select name="lockout_type" x-model="type"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-800 dark:text-white focus:border-brand-500 focus:outline-none">
                    <option value="permanent">Permanent (manual / email unlock)</option>
                    <option value="temporary">Temporary (auto-unlock)</option>
                </select>
                <p class="mt-1 text-xs text-gray-400">How a locked account is released.</p>
            </div>

            {{-- Lockout duration (only if temporary) --}}
            <div x-show="type === 'temporary'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Lockout duration (minutes)</label>
                <input type="number" name="lockout_duration_minutes" min="1" max="1440" value="{{ old('lockout_duration_minutes', $settings->lockout_duration_minutes) }}"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-transparent px-3 py-2 text-sm text-gray-800 dark:text-white focus:border-brand-500 focus:outline-none">
                <p class="mt-1 text-xs text-gray-400">Account unlocks automatically after this delay.</p>
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit"
                    class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 transition">
                Save changes
            </button>
        </div>
    </form>
</div>

@endsection
