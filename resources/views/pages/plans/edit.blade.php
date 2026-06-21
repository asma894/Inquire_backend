@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Edit Plan" />

<div class="max-w-xl">
    <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 shadow-sm p-6 space-y-6">

        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Edit Plan</h2>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $plan->badge_class }}">
                {{ strtoupper($plan->slug) }}
            </span>
        </div>

        <form action="{{ route('plans.update', $plan) }}" method="POST">
            @csrf
            @method('PATCH')

            {{-- Name --}}
            <div class="space-y-1 mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Plan Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $plan->name) }}" required
                       class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            {{-- Price & Interval --}}
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div class="space-y-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Price (USD) <span class="text-red-500">*</span></label>
                    <input type="number" name="price" value="{{ old('price', $plan->price) }}" min="0" step="0.01" required
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    @error('price')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Billing Interval <span class="text-red-500">*</span></label>
                    <select name="interval" required
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <option value="month" {{ old('interval', $plan->interval) === 'month' ? 'selected' : '' }}>Monthly</option>
                        <option value="year"  {{ old('interval', $plan->interval) === 'year'  ? 'selected' : '' }}>Yearly</option>
                    </select>
                </div>
            </div>

            {{-- Feature limits --}}
            <div class="space-y-3 mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Feature Limits</label>
                <p class="text-xs text-gray-400">Use <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">-1</code> for unlimited. Use <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">0</code> to disable.</p>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Max Datasets</label>
                        <input type="number" name="features[max_datasets]" value="{{ old('features.max_datasets', $plan->features['max_datasets'] ?? '') }}" min="-1"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">AI Messages / Month</label>
                        <input type="number" name="features[ai_messages]" value="{{ old('features.ai_messages', $plan->features['ai_messages'] ?? '') }}" min="-1"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 px-4 py-3">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Exports</p>
                        <p class="text-xs text-gray-400">Allow users to export data and reports.</p>
                    </div>
                    <label class="relative inline-flex cursor-pointer items-center">
                        <input type="hidden" name="features[exports]" value="0">
                        <input type="checkbox" name="features[exports]" value="1" class="sr-only peer"
                               {{ old('features.exports', $plan->features['exports'] ?? false) ? 'checked' : '' }}>
                        <div class="h-6 w-11 rounded-full bg-gray-200 peer-checked:bg-brand-500 peer-focus:ring-2 peer-focus:ring-brand-300 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:translate-x-full dark:bg-gray-700"></div>
                    </label>
                </div>
            </div>

            {{-- Trial eligible --}}
            <div class="flex items-center gap-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 px-4 py-3 mb-4">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Free Trial Eligible</p>
                    <p class="text-xs text-gray-400">If enabled, new users can start a 14-day trial on this plan.</p>
                </div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="hidden" name="is_trial_eligible" value="0">
                    <input type="checkbox" name="is_trial_eligible" value="1" class="sr-only peer"
                           {{ old('is_trial_eligible', $plan->is_trial_eligible) ? 'checked' : '' }}>
                    <div class="h-6 w-11 rounded-full bg-gray-200 peer-checked:bg-brand-500 peer-focus:ring-2 peer-focus:ring-brand-300 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:translate-x-full dark:bg-gray-700"></div>
                </label>
            </div>

            {{-- Active --}}
            <div class="flex items-center gap-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 px-4 py-3 mb-6">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Active</p>
                    <p class="text-xs text-gray-400">Inactive plans are hidden from the mobile app.</p>
                </div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="sr-only peer"
                           {{ old('is_active', $plan->is_active) ? 'checked' : '' }}>
                    <div class="h-6 w-11 rounded-full bg-gray-200 peer-checked:bg-brand-500 peer-focus:ring-2 peer-focus:ring-brand-300 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:translate-x-full dark:bg-gray-700"></div>
                </label>
            </div>

            <div class="flex items-center gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                <button type="submit"
                        class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600 transition-colors shadow-sm">
                    Save Changes
                </button>
                <a href="{{ route('plans.index') }}"
                   class="rounded-lg border border-gray-300 dark:border-gray-600 px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection