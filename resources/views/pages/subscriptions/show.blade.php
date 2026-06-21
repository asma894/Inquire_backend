@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Subscription Detail" />

<div class="space-y-5 sm:space-y-6 max-w-4xl">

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

    {{-- User + current subscription card --}}
    @php $sub = $user->activeSubscription; @endphp
    <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 shadow-sm p-6">
        <div class="flex items-start justify-between gap-4 flex-wrap">
            <div>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $user->name }}</h2>
                <p class="text-sm text-gray-400">{{ $user->email }}</p>
                <p class="text-xs text-gray-400 mt-1">Joined {{ $user->created_at->format('M d, Y') }}</p>
            </div>
            <div class="text-right">
                @if($sub)
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-semibold {{ $sub->status_badge_class }}">
                        {{ $sub->status_label }}
                    </span>
                    <p class="text-sm font-medium text-gray-800 dark:text-white mt-2">{{ $sub->plan->name }} — {{ ucfirst($sub->type) }}</p>
                    @if($sub->ends_at)
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ $sub->is_trialing ? 'Trial ends' : 'Renews' }} {{ $sub->ends_at->format('M d, Y') }}
                            @if($sub->is_trialing)
                                <span class="{{ $sub->trial_days_left <= 3 ? 'text-red-500 font-semibold' : 'text-gray-500' }}">
                                    ({{ $sub->trial_days_left }} days left)
                                </span>
                            @endif
                        </p>
                    @endif
                @else
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                        No active subscription
                    </span>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Change Plan --}}
        <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white mb-4">Change Plan</h3>
            <form action="{{ route('subscriptions.change-plan', $user) }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Plan</label>
                    <select name="plan_id" required
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" {{ $sub?->plan_id === $plan->id ? 'selected' : '' }}>
                                {{ $plan->name }} — {{ $plan->price_label }} / {{ $plan->interval_label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Type</label>
                        <select name="type" required
                                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="trial" {{ $sub?->type === 'trial' ? 'selected' : '' }}>Trial</option>
                            <option value="paid"  {{ $sub?->type === 'paid'  ? 'selected' : '' }}>Paid</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Status</label>
                        <select name="status" required
                                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                            <option value="trialing" {{ $sub?->status === 'trialing' ? 'selected' : '' }}>Trialing</option>
                            <option value="active"   {{ $sub?->status === 'active'   ? 'selected' : '' }}>Active</option>
                            <option value="pending"  {{ $sub?->status === 'pending'  ? 'selected' : '' }}>Pending</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Expires At</label>
                    <input type="date" name="expires_at" value="{{ old('expires_at', $sub?->ends_at?->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Admin Notes</label>
                    <textarea name="notes" rows="2" placeholder="Optional internal note…"
                              class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
                </div>
                <button type="submit"
                        class="w-full rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 transition-colors">
                    Apply Change
                </button>
            </form>
        </div>

        <div class="space-y-5">
            {{-- Extend --}}
            <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white mb-4">Extend Subscription</h3>
                <form action="{{ route('subscriptions.extend', $user) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Days to Add</label>
                        <input type="number" name="days" value="30" min="1" max="3650" required
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Notes</label>
                        <input type="text" name="notes" placeholder="Optional reason…"
                               class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <button type="submit" {{ !$sub ? 'disabled' : '' }}
                            class="w-full rounded-lg border border-brand-500 text-brand-500 px-4 py-2.5 text-sm font-medium hover:bg-brand-50 dark:hover:bg-brand-900/20 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                        Extend
                    </button>
                </form>
            </div>

            {{-- Cancel --}}
            @if($sub && $sub->is_active)
            <div class="rounded-2xl border border-red-200 dark:border-red-900 bg-white dark:bg-gray-900 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-red-700 dark:text-red-400 mb-1">Cancel Subscription</h3>
                <p class="text-xs text-gray-400 mb-4">This will immediately deactivate the user's subscription.</p>
                <form action="{{ route('subscriptions.cancel', $user) }}" method="POST"
                      onsubmit="return confirm('Cancel {{ addslashes($user->name) }}\'s subscription?')">
                    @csrf
                    <input type="text" name="notes" placeholder="Reason for cancellation (optional)"
                           class="w-full mb-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-red-400">
                    <button type="submit"
                            class="w-full rounded-lg bg-red-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-red-600 transition-colors">
                        Cancel Subscription
                    </button>
                </form>
            </div>
            @endif
        </div>

    </div>

    {{-- Subscription history --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white">Subscription History</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Plan</th>
                        <th class="px-5 py-3 font-medium">Type</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium">Started</th>
                        <th class="px-5 py-3 font-medium">Ended</th>
                        <th class="px-5 py-3 font-medium">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($user->subscriptions->sortByDesc('created_at') as $s)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50">
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $s->plan->badge_class }}">
                                {{ $s->plan->name }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-xs capitalize text-gray-500 dark:text-gray-400">{{ $s->type }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $s->status_badge_class }}">
                                {{ $s->status_label }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-xs text-gray-500 dark:text-gray-400">{{ $s->starts_at?->format('M d, Y') ?? '—' }}</td>
                        <td class="px-5 py-3 text-xs text-gray-500 dark:text-gray-400">{{ $s->ends_at?->format('M d, Y') ?? '—' }}</td>
                        <td class="px-5 py-3 text-xs text-gray-400 max-w-xs truncate">{{ $s->notes ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400 text-sm">No history yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

   {{-- ── Payment History ─────────────────────────────────────────────────── --}}
<div id="payments" class="rounded-2xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-gray-800 dark:text-white">Payment History</h3>
        @php
            $allPayments = $user->subscriptions->flatMap(fn($s) => $s->payments)->sortByDesc('created_at');
            $pendingPayments = $allPayments->where('status', 'pending')->count();
        @endphp
        @if($pendingPayments > 0)
        <span class="inline-flex items-center justify-center rounded-full bg-yellow-400 text-white text-xs font-bold w-5 h-5">
            {{ $pendingPayments }}
        </span>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-5 py-3 font-medium">Plan</th>
                    <th class="px-5 py-3 font-medium">Amount</th>
                    <th class="px-5 py-3 font-medium">Reference</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium">Submitted</th>
                    <th class="px-5 py-3 font-medium">Reviewed By</th>
                    <th class="px-5 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($allPayments as $payment)
                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors"
                    x-data="{ showReceipt: false, showApprove: false, showReject: false }">

                    <td class="px-5 py-3">
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $payment->plan->badge_class }}">
                            {{ $payment->plan->name }}
                        </span>
                    </td>

                    <td class="px-5 py-3 font-medium text-gray-800 dark:text-white">
                        {{ $payment->amount_label }}
                    </td>

                    <td class="px-5 py-3">
                        @if($payment->reference)
                            <code class="rounded bg-gray-100 dark:bg-gray-800 px-2 py-0.5 text-xs font-mono text-gray-600 dark:text-gray-300">
                                {{ $payment->reference }}
                            </code>
                        @else
                            <span class="text-gray-400 text-xs">—</span>
                        @endif
                    </td>

                    <td class="px-5 py-3">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $payment->status_badge_class }}">
                            {{ ucfirst($payment->status) }}
                        </span>
                    </td>

                    <td class="px-5 py-3 text-xs text-gray-500 dark:text-gray-400">
                        {{ $payment->created_at->format('M d, Y') }}
                        <span class="block text-gray-400">{{ $payment->created_at->format('H:i') }}</span>
                    </td>

                    <td class="px-5 py-3 text-xs text-gray-500 dark:text-gray-400">
                        {{ $payment->reviewer?->name ?? '—' }}
                        @if($payment->reviewed_at)
                            <span class="block text-gray-400">{{ $payment->reviewed_at->format('M d') }}</span>
                        @endif
                    </td>

                    <td class="px-5 py-3">
                        <div class="flex items-center justify-end gap-2">

                            {{-- View Receipt button --}}
                            <button @click="showReceipt = !showReceipt"
                                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 dark:border-gray-700 px-3 py-1.5 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                Receipt
                            </button>

                            {{-- Approve/Reject for pending --}}
                            @if($payment->status === 'pending')
                            <div x-show="!showApprove && !showReject" class="flex gap-2">
                                <button @click="showApprove = true"
                                        class="rounded-lg bg-green-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-600 transition-colors">
                                    Approve
                                </button>
                                <button @click="showReject = true"
                                        class="rounded-lg border border-red-300 text-red-600 px-3 py-1.5 text-xs font-medium hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                    Reject
                                </button>
                            </div>

                            <div x-show="showApprove" x-cloak class="flex items-center gap-2">
                                <form action="{{ route('payments.approve', $payment) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    <input type="text" name="admin_notes" placeholder="Notes (optional)"
                                           class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-2 py-1.5 text-xs w-32 focus:outline-none focus:ring-1 focus:ring-brand-500">
                                    <button type="submit" class="rounded-lg bg-green-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-600">Confirm</button>
                                </form>
                                <button @click="showApprove = false" class="text-gray-400 hover:text-gray-600 text-xs">Cancel</button>
                            </div>

                            <div x-show="showReject" x-cloak class="flex items-center gap-2">
                                <form action="{{ route('payments.reject', $payment) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    <input type="text" name="admin_notes" placeholder="Reason (required)" required
                                           class="rounded-lg border border-red-300 bg-white dark:bg-gray-800 px-2 py-1.5 text-xs w-36 focus:outline-none focus:ring-1 focus:ring-red-400">
                                    <button type="submit" class="rounded-lg bg-red-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-600">Confirm</button>
                                </form>
                                <button @click="showReject = false" class="text-gray-400 hover:text-gray-600 text-xs">Cancel</button>
                            </div>
                            @endif

                        </div>

                        {{-- Receipt panel --}}
                        <div x-show="showReceipt" x-cloak
                             class="mt-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 p-4 text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <h4 class="font-semibold text-gray-800 dark:text-white text-sm">Payment Receipt</h4>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $payment->status_badge_class }}">
                                    {{ ucfirst($payment->status) }}
                                </span>
                            </div>
                            <div class="border-t border-gray-200 dark:border-gray-700 pt-2 space-y-1.5">
                                <div class="flex justify-between">
                                    <span class="text-gray-500">User</span>
                                    <span class="font-medium text-gray-800 dark:text-white">{{ $user->name }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Email</span>
                                    <span class="text-gray-600 dark:text-gray-300">{{ $user->email }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Plan</span>
                                    <span class="font-medium text-gray-800 dark:text-white">{{ $payment->plan->name }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Amount</span>
                                    <span class="font-bold text-gray-800 dark:text-white">{{ $payment->amount_label }}</span>
                                </div>
                                @if($payment->reference)
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Reference</span>
                                    <code class="font-mono text-gray-600 dark:text-gray-300">{{ $payment->reference }}</code>
                                </div>
                                @endif
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Submitted</span>
                                    <span class="text-gray-600 dark:text-gray-300">{{ $payment->created_at->format('M d, Y H:i') }}</span>
                                </div>
                                @if($payment->reviewed_at)
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Reviewed By</span>
                                    <span class="text-gray-600 dark:text-gray-300">{{ $payment->reviewer?->name }} on {{ $payment->reviewed_at->format('M d, Y') }}</span>
                                </div>
                                @endif
                                @if($payment->admin_notes)
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Notes</span>
                                    <span class="text-gray-600 dark:text-gray-300 text-right max-w-xs">{{ $payment->admin_notes }}</span>
                                </div>
                                @endif
                            </div>
                        </div>
                    </td>

                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-8 text-center text-gray-400 text-sm">No payments yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

    <div class="pt-1">
        <a href="{{ route('subscriptions.index') }}"
           class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Subscriptions
        </a>
    </div>

</div>
@endsection