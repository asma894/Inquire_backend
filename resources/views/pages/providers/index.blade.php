@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Providers" />

<div class="space-y-5 sm:space-y-6">

    {{-- ── Header ──────────────────────────────────────────────────────────────── --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white">Providers</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Control which connection types are available to your mobile app users. Users connect their own data — you control which types they can use.
            </p>
        </div>
        <a href="{{ route('providers.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-600 transition-colors whitespace-nowrap">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Add Provider
        </a>
    </div>

    {{-- ── Flash message ───────────────────────────────────────────────────────── --}}
    @if(session('success'))
        <div class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/20 dark:border-green-800 dark:text-green-300">
            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- ── Providers table ──────────────────────────────────────────────────────── --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-5 py-3.5 font-medium">Name</th>
                        <th class="px-5 py-3.5 font-medium">Type</th>
                        <th class="px-5 py-3.5 font-medium">Slug</th>
                        <th class="px-5 py-3.5 font-medium">Status</th>
                        <th class="px-5 py-3.5 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($providers as $provider)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors"
                        x-data="{ toggling: false }">

                        {{-- Name --}}
                        <td class="px-5 py-4">
                            <p class="font-medium text-gray-900 dark:text-white">{{ $provider->name }}</p>
                        </td>

                        {{-- Type badge --}}
                        <td class="px-5 py-4">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $provider->type_badge_class }}">
                                {{ strtoupper($provider->type) }}
                            </span>
                        </td>

                        {{-- Slug --}}
                        <td class="px-5 py-4">
                            <code class="rounded bg-gray-100 dark:bg-gray-800 px-2 py-0.5 text-xs font-mono text-gray-600 dark:text-gray-300">
                                {{ $provider->slug }}
                            </code>
                        </td>

                        {{-- Enable / Disable toggle --}}
                        <td class="px-5 py-4">
                            <button
                                x-on:click="
                                    toggling = true;
                                    fetch('{{ route('providers.toggle-enabled', $provider) }}', {
                                        method: 'PATCH',
                                        headers: {
                                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                            'Accept': 'application/json',
                                        }
                                    })
                                    .then(r => r.json())
                                    .then(d => { if (d.success) window.location.reload(); })
                                    .finally(() => { toggling = false; });
                                "
                                :disabled="toggling"
                                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition-colors disabled:opacity-60
                                    {{ $provider->is_enabled
                                        ? 'bg-green-100 text-green-700 hover:bg-red-50 hover:text-red-600 dark:bg-green-900/30 dark:text-green-400 dark:hover:bg-red-900/20 dark:hover:text-red-400'
                                        : 'bg-gray-100 text-gray-500 hover:bg-green-50 hover:text-green-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-green-900/20 dark:hover:text-green-400' }}"
                                title="{{ $provider->is_enabled ? 'Click to disable' : 'Click to enable' }}">
                                <template x-if="!toggling">
                                    <span class="flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $provider->is_enabled ? 'bg-green-500' : 'bg-gray-400' }}"></span>
                                        {{ $provider->is_enabled ? 'Enabled' : 'Disabled' }}
                                    </span>
                                </template>
                                <template x-if="toggling">
                                    <span>…</span>
                                </template>
                            </button>
                        </td>

                        {{-- Actions: Edit + Delete --}}
                        <td class="px-5 py-4">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('providers.edit', $provider) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Edit
                                </a>

                                <form action="{{ route('providers.destroy', $provider) }}" method="POST"
                                      onsubmit="return confirm('Delete \'{{ addslashes($provider->name) }}\'? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-gray-400 border border-gray-200 dark:border-gray-700 hover:bg-red-50 hover:text-red-600 hover:border-red-200 dark:hover:bg-red-900/20 dark:hover:text-red-400 dark:hover:border-red-800 transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>

                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-5 py-16 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-12 h-12 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-700 dark:text-gray-300">No providers yet</p>
                                    <p class="text-sm text-gray-400 mt-0.5">Add a provider to control which connection types appear in the mobile app.</p>
                                </div>
                                <a href="{{ route('providers.create') }}"
                                   class="mt-1 inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    Add Provider
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($providers->hasPages())
            <div class="border-t border-gray-100 dark:border-gray-700 px-5 py-3">
                {{ $providers->links() }}
            </div>
        @endif
    </div>

    {{-- ── Info card ────────────────────────────────────────────────────────────── --}}
    <div class="rounded-2xl border border-blue-200 bg-blue-50 dark:bg-blue-900/20 dark:border-blue-800 p-5">
        <h3 class="text-sm font-semibold text-blue-800 dark:text-blue-300 mb-1.5">How providers work</h3>
        <p class="text-sm text-blue-700 dark:text-blue-400">
            Enabled providers appear in the mobile app via
            <code class="rounded bg-blue-100 dark:bg-blue-800/40 px-1.5 py-0.5 text-xs font-mono">GET /api/providers</code>.
            Each user then connects their own data source (their own Firebase project, database, or file) using the enabled connection types.
        </p>
    </div>

</div>
@endsection
