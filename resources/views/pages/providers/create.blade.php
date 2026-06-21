@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Add Provider" />

<div class="max-w-2xl" x-data="providerForm()">

    <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 shadow-sm p-6 space-y-6">
        <div>
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Add Dataset Provider</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Enable a connection type for your mobile app. Users enter their own URLs, credentials, or files when they create a dataset — you only choose which types are available.
            </p>
        </div>

        <form action="{{ route('providers.store') }}" method="POST">
            @csrf

            {{-- Name --}}
            <div class="space-y-1 mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Display Name <span class="text-red-500">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       @input="updateSlug($event.target.value); updateType($event.target.value)"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500"
                       placeholder="e.g. My Firebase Database">
                @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Type --}}
            <div class="space-y-1 mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Type <span class="text-red-500">*</span>
                </label>
                <select name="type" required x-model="selectedType"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">— Select type —</option>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" {{ old('type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Slug --}}
            <div class="space-y-1 mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Slug
                    <span class="ml-1 text-xs text-gray-400 font-normal">(auto-generated)</span>
                </label>
                <input type="text" name="slug" x-model="slug" value="{{ old('slug') }}"
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm font-mono text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500"
                       placeholder="auto-generated">
                @error('slug')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Mobile setup info --}}
            <template x-if="selectedType">
                <div class="rounded-xl border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-900/20 p-4 mb-4">
                    <p class="text-sm text-blue-700 dark:text-blue-400" x-show="['pdf','excel','csv'].includes(selectedType)">
                        ✅ <strong x-text="selectedType?.toUpperCase()"></strong> is a file upload type. When enabled, mobile users upload their own files — no admin credentials needed.
                    </p>
                    <p class="text-sm text-blue-700 dark:text-blue-400" x-show="!['pdf','excel','csv'].includes(selectedType) && selectedType !== 'google_sheets'">
                        ✅ <strong x-text="selectedType?.replace('_',' ')"></strong> will appear in the mobile app. Each user enters their own connection details (URL, credentials, etc.) when creating a dataset.
                    </p>
                    <p class="text-sm text-blue-700 dark:text-blue-400" x-show="selectedType === 'google_sheets'">
                        ✅ <strong>Google Sheets</strong> will appear in the mobile app. Users can paste a public Sheets link <em>or</em> drag &amp; drop a CSV/Excel file exported from Sheets.
                    </p>
                </div>
            </template>

            {{-- Enabled toggle --}}
            <div class="flex items-center justify-between rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 px-4 py-3 mb-6">
                <div>
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Enabled</p>
                    <p class="text-xs text-gray-400">When enabled, this connection type is visible in the mobile app.</p>
                </div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" value="1" class="sr-only peer" checked>
                    <div class="h-6 w-11 rounded-full bg-gray-200 peer-checked:bg-brand-500 peer-focus:ring-2 peer-focus:ring-brand-300 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:translate-x-full dark:bg-gray-700"></div>
                </label>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                <button type="submit"
                        class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600 transition-colors shadow-sm">
                    Create Provider
                </button>
                <a href="{{ route('providers.index') }}"
                   class="rounded-lg border border-gray-300 dark:border-gray-600 px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function providerForm() {
    return {
        slug: '{{ old('slug', '') }}',
        selectedType: '{{ old('type', '') }}',
        slugManuallyEdited: false,

        updateSlug(name) {
            if (this.slugManuallyEdited) return;
            this.slug = name.toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .trim()
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
        },
    };
}
</script>
@endsection