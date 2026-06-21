@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Edit Provider" />

<div class="max-w-2xl">
    <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 shadow-sm p-6 space-y-6">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Edit Provider</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Rename or enable/disable this connection type. Users enter their own credentials on mobile.</p>
            </div>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $provider->type_badge_class }}">
                {{ strtoupper($provider->type) }}
            </span>
        </div>

        <form action="{{ route('providers.update', $provider) }}" method="POST">
            @csrf
            @method('PUT')

            {{-- Name --}}
            <div class="space-y-1 mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Display Name <span class="text-red-500">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name', $provider->name) }}" required
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Type (read-only) --}}
            <div class="space-y-1 mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Type</label>
                <div class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/60 px-3 py-2.5 text-sm text-gray-500 dark:text-gray-400">
                    {{ $types[$provider->type] ?? $provider->type }}
                    <span class="ml-2 text-xs text-gray-400">(cannot be changed)</span>
                </div>
            </div>

            {{-- Slug --}}
            <div class="space-y-1 mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Slug
                    <span class="ml-1 text-xs text-amber-500 font-normal">⚠️ Changing this breaks mobile app references.</span>
                </label>
                <input type="text" name="slug" value="{{ old('slug', $provider->slug) }}"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                @error('slug')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Mobile setup info --}}
            <div class="rounded-xl border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-900/20 p-4 mb-4">
                @if($provider->isFileUploadType())
                    <p class="text-sm text-blue-700 dark:text-blue-400">
                        ✅ <strong>{{ strtoupper($provider->type) }}</strong> is a file upload type. Mobile users upload their own files — no admin credentials are stored here.
                    </p>
                @elseif($provider->type === 'google_sheets')
                    <p class="text-sm text-blue-700 dark:text-blue-400">
                        ✅ <strong>Google Sheets</strong> is enabled for mobile. Users can paste a public Sheets link or upload a CSV/Excel file when creating a dataset.
                    </p>
                @else
                    <p class="text-sm text-blue-700 dark:text-blue-400">
                        ✅ <strong>{{ $types[$provider->type] ?? strtoupper($provider->type) }}</strong> is enabled for mobile. Each user enters their own connection details when creating a dataset.
                    </p>
                @endif
            </div>

            {{-- Enabled toggle --}}
            <div class="flex items-center justify-between rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 px-4 py-3 mb-6">
                <div>
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Enabled</p>
                    <p class="text-xs text-gray-400">Disabling hides this connection type from the mobile app immediately.</p>
                </div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" value="1" class="sr-only peer"
                           {{ old('is_enabled', $provider->is_enabled) ? 'checked' : '' }}>
                    <div class="h-6 w-11 rounded-full bg-gray-200 peer-checked:bg-brand-500 peer-focus:ring-2 peer-focus:ring-brand-300 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:translate-x-full dark:bg-gray-700"></div>
                </label>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                <button type="submit"
                        class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600 transition-colors shadow-sm">
                    Save Changes
                </button>
                <a href="{{ route('providers.index') }}"
                   class="rounded-lg border border-gray-300 dark:border-gray-600 px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection