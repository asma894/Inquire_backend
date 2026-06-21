@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Plans" />

<div class="space-y-5 sm:space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white">Plans</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Manage pricing, feature limits, and availability for each subscription plan.
            </p>
        </div>
    </div>

    @if(session('success'))
        <div class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/20 dark:border-green-800 dark:text-green-300">
            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Plans cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach($plans as $plan)
        <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 shadow-sm overflow-hidden"
             x-data="{ toggling: false }">

            {{-- Card header --}}
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $plan->badge_class }}">
                        {{ strtoupper($plan->slug) }}
                    </span>
                    <span class="text-lg font-bold text-gray-900 dark:text-white">{{ $plan->price_label }}</span>
                    <span class="text-xs text-gray-400">/ {{ $plan->interval_label }}</span>
                </div>

                {{-- Active toggle --}}
                <button
                    x-on:click="
                        toggling = true;
                        fetch('{{ route('plans.toggle-active', $plan) }}', {
                            method: 'PATCH',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }
                        })
                        .then(r => r.json())
                        .then(d => { if (d.success) window.location.reload(); })
                        .finally(() => toggling = false);
                    "
                    :disabled="toggling"
                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium transition-colors disabled:opacity-60
                        {{ $plan->is_active
                            ? 'bg-green-100 text-green-700 hover:bg-red-50 hover:text-red-600 dark:bg-green-900/30 dark:text-green-400'
                            : 'bg-gray-100 text-gray-500 hover:bg-green-50 hover:text-green-700 dark:bg-gray-800 dark:text-gray-400' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $plan->is_active ? 'bg-green-500' : 'bg-gray-400' }}"></span>
                    {{ $plan->is_active ? 'Active' : 'Inactive' }}
                </button>
            </div>

            {{-- Stats --}}
            <div class="px-5 py-4 grid grid-cols-2 gap-3 text-center border-b border-gray-100 dark:border-gray-700">
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $plan->subscriptions_count }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">Subscribers</p>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 capitalize">{{ $plan->interval_label }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">Billing</p>
                </div>
            </div>

            {{-- Features --}}
            <div class="px-5 py-4 space-y-2">
                @if($plan->features)
                    @foreach($plan->features as $key => $value)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500 dark:text-gray-400 capitalize">{{ str_replace('_', ' ', $key) }}</span>
                        <span class="font-medium text-gray-800 dark:text-white">
                            @if(is_bool($value))
                                {{ $value ? '✓' : '✗' }}
                            @elseif($value === -1)
                                Unlimited
                            @else
                                {{ $value }}
                            @endif
                        </span>
                    </div>
                    @endforeach
                @else
                    <p class="text-xs text-gray-400">No feature limits configured.</p>
                @endif
            </div>

            {{-- Edit button --}}
            <div class="px-5 pb-4">
                <a href="{{ route('plans.edit', $plan) }}"
                   class="block w-full text-center rounded-lg border border-gray-200 dark:border-gray-700 px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                    Edit Plan
                </a>
            </div>

        </div>
        @endforeach
    </div>

</div>
@endsection