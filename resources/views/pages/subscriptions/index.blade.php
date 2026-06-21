@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Subscriptions" />

<div class="space-y-5 sm:space-y-6">

    {{-- Header --}}
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white">Subscriptions</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">All users with a subscription. Click a user to view details, change plan, or extend.</p>
    </div>

    @if(session('success'))
        <div class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/20 dark:border-green-800 dark:text-green-300">
            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Filters --}}
    <form method="GET" class="flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name or email…"
               class="flex-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">

        <select name="status"
                class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
            <option value="">All Statuses</option>
            @foreach($statuses as $s)
                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
            @endforeach
        </select>

        <select name="plan"
                class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
            <option value="">All Plans</option>
            @foreach($plans as $plan)
                <option value="{{ $plan->slug }}" {{ request('plan') === $plan->slug ? 'selected' : '' }}>{{ $plan->name }}</option>
            @endforeach
        </select>

        <button type="submit"
                class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 transition-colors">
            Filter
        </button>
        @if(request()->hasAny(['search','status','plan']))
            <a href="{{ route('subscriptions.index') }}"
               class="rounded-lg border border-gray-300 dark:border-gray-600 px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                Clear
            </a>
        @endif
    </form>

    {{-- Table --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-5 py-3.5 font-medium">User</th>
                        <th class="px-5 py-3.5 font-medium">Plan</th>
                        <th class="px-5 py-3.5 font-medium">Type</th>
                        <th class="px-5 py-3.5 font-medium">Status</th>
                        <th class="px-5 py-3.5 font-medium">Expires</th>
                        <th class="px-5 py-3.5 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($users as $user)
                    @php $sub = $user->activeSubscription; @endphp
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">

                        <td class="px-5 py-4">
                            <p class="font-medium text-gray-900 dark:text-white">{{ $user->name }}</p>
                            <p class="text-xs text-gray-400">{{ $user->email }}</p>
                        </td>

                        <td class="px-5 py-4">
                            @if($sub?->plan)
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $sub->plan->badge_class }}">
                                    {{ $sub->plan->name }}
                                </span>
                            @else
                                <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>

                        <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400 capitalize">
                            {{ $sub?->type ?? '—' }}
                        </td>

                        <td class="px-5 py-4">
                            @if($sub)
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $sub->status_badge_class }}">
                                    {{ $sub->status_label }}
                                </span>
                            @else
                                <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>

                        <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400">
                            @if($sub?->ends_at)
                                {{ $sub->ends_at->format('M d, Y') }}
                                @if($sub->is_trialing && $sub->trial_days_left <= 3)
                                    <span class="ml-1 text-red-500 font-medium">({{ $sub->trial_days_left }}d left)</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>

                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('subscriptions.show', $user) }}"
                                   class="inline-flex items-center gap-1 rounded-lg border border-gray-200 dark:border-gray-700 px-3 py-1.5 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                    Manage
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                                <a href="{{ route('subscriptions.show', $user) }}#payments"
                                   class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 dark:border-indigo-700/50 px-3 py-1.5 text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-colors">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    Payments
                                </a>
                            </div>
                        </td>

                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-14 text-center">
                            <p class="font-medium text-gray-700 dark:text-gray-300">No subscriptions found</p>
                            <p class="text-sm text-gray-400 mt-1">Users without subscriptions won't appear here.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="border-t border-gray-100 dark:border-gray-700 px-5 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </div>

</div>
@endsection