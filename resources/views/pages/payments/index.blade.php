@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Payments" />

<div class="space-y-5 sm:space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white">
                Payments
                @if($pendingCount > 0)
                    <span class="ml-2 inline-flex items-center justify-center rounded-full bg-yellow-400 text-white text-xs font-bold w-5 h-5">
                        {{ $pendingCount }}
                    </span>
                @endif
            </h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Review and approve or reject pending payment submissions.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/20 dark:border-green-800 dark:text-green-300">
            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:bg-red-900/20 dark:border-red-800 dark:text-red-300">
            {{ session('error') }}
        </div>
    @endif

    {{-- Filters --}}
    <form method="GET" class="flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by user name or email…"
               class="flex-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">

        <select name="status"
                class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
            <option value="">All Statuses</option>
            <option value="pending"  {{ request('status') === 'pending'  ? 'selected' : '' }}>Pending</option>
            <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
            <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
        </select>

        <button type="submit"
                class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 transition-colors">
            Filter
        </button>
        @if(request()->hasAny(['search','status']))
            <a href="{{ route('payments.index') }}"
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
                        <th class="px-5 py-3.5 font-medium">Amount</th>
                        <th class="px-5 py-3.5 font-medium">Reference</th>
                        <th class="px-5 py-3.5 font-medium">Status</th>
                        <th class="px-5 py-3.5 font-medium">Submitted</th>
                        <th class="px-5 py-3.5 font-medium">Reviewed By</th>
                        <th class="px-5 py-3.5 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($payments as $payment)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors"
                        x-data="{ showApprove: false, showReject: false }">

                        <td class="px-5 py-4">
                            <p class="font-medium text-gray-900 dark:text-white">{{ $payment->user->name }}</p>
                            <p class="text-xs text-gray-400">{{ $payment->user->email }}</p>
                        </td>

                        <td class="px-5 py-4">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $payment->plan->badge_class }}">
                                {{ $payment->plan->name }}
                            </span>
                        </td>

                        <td class="px-5 py-4 font-medium text-gray-800 dark:text-white">
                            {{ $payment->amount_label }}
                        </td>

                        <td class="px-5 py-4">
                            @if($payment->reference)
                                <code class="rounded bg-gray-100 dark:bg-gray-800 px-2 py-0.5 text-xs font-mono text-gray-600 dark:text-gray-300">
                                    {{ $payment->reference }}
                                </code>
                            @else
                                <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>

                        <td class="px-5 py-4">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $payment->status_badge_class }}">
                                {{ ucfirst($payment->status) }}
                            </span>
                            @if($payment->admin_notes)
                                <p class="text-xs text-gray-400 mt-0.5 max-w-xs truncate" title="{{ $payment->admin_notes }}">
                                    {{ $payment->admin_notes }}
                                </p>
                            @endif
                        </td>

                        <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400">
                            {{ $payment->created_at->format('M d, Y') }}
                            <span class="block text-gray-400">{{ $payment->created_at->format('H:i') }}</span>
                        </td>

                        <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400">
                            {{ $payment->reviewer?->name ?? '—' }}
                            @if($payment->reviewed_at)
                                <span class="block text-gray-400">{{ $payment->reviewed_at->format('M d') }}</span>
                            @endif
                        </td>

                        <td class="px-5 py-4">
                            @if($payment->status === 'pending')
                            <div class="flex items-center justify-end gap-2">

                                {{-- Approve --}}
                                <div x-show="!showApprove && !showReject">
                                    <button x-on:click="showApprove = true"
                                            class="inline-flex items-center gap-1 rounded-lg bg-green-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-600 transition-colors">
                                        Approve
                                    </button>
                                </div>

                                {{-- Reject --}}
                                <div x-show="!showApprove && !showReject">
                                    <button x-on:click="showReject = true"
                                            class="inline-flex items-center gap-1 rounded-lg border border-red-300 text-red-600 px-3 py-1.5 text-xs font-medium hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                        Reject
                                    </button>
                                </div>

                                {{-- Approve inline form --}}
                                <div x-show="showApprove" x-cloak class="flex items-center gap-2">
                                    <form action="{{ route('payments.approve', $payment) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        <input type="text" name="admin_notes" placeholder="Notes (optional)"
                                               class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-2 py-1.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-brand-500 w-36">
                                        <button type="submit"
                                                class="rounded-lg bg-green-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-600 transition-colors">
                                            Confirm
                                        </button>
                                    </form>
                                    <button x-on:click="showApprove = false" class="text-gray-400 hover:text-gray-600 text-xs">Cancel</button>
                                </div>

                                {{-- Reject inline form --}}
                                <div x-show="showReject" x-cloak class="flex items-center gap-2">
                                    <form action="{{ route('payments.reject', $payment) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        <input type="text" name="admin_notes" placeholder="Reason (required)" required
                                               class="rounded-lg border border-red-300 bg-white dark:bg-gray-800 px-2 py-1.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-red-400 w-40">
                                        <button type="submit"
                                                class="rounded-lg bg-red-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-600 transition-colors">
                                            Confirm
                                        </button>
                                    </form>
                                    <button x-on:click="showReject = false" class="text-gray-400 hover:text-gray-600 text-xs">Cancel</button>
                                </div>

                            </div>
                            @else
                                <span class="text-xs text-gray-400 text-right block">Reviewed</span>
                            @endif
                        </td>

                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-5 py-14 text-center">
                            <p class="font-medium text-gray-700 dark:text-gray-300">No payments found</p>
                            <p class="text-sm text-gray-400 mt-1">Payments will appear here when users submit them from the mobile app.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="border-t border-gray-100 dark:border-gray-700 px-5 py-3">
                {{ $payments->links() }}
            </div>
        @endif
    </div>

</div>
@endsection