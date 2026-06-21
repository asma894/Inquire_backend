@extends('layouts.app')

@section('content')

{{-- ── Row 1: Primary stat tiles ───────────────────────────────────────────── --}}
<div class="grid grid-cols-2 xl:grid-cols-4 gap-5 mb-5">

    {{-- Mobile Users --}}
    <div class="dash-card p-[22px] flex flex-col gap-4 min-h-[168px]">
        <div class="flex items-start justify-between">
            <span class="dash-ic dash-ic-indigo">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10.5 18.5h3"/>
                </svg>
            </span>
            <span class="dash-pill dash-pill-up">+{{ $newUsersThisWeek }} this week</span>
        </div>
        <div class="mt-auto flex flex-col gap-0.5">
            <div class="dash-num text-[42px] font-extrabold leading-none tracking-[-0.03em] [font-variant-numeric:tabular-nums]">{{ $mobileUsers }}</div>
            <div class="dash-label text-sm font-semibold">Mobile Users</div>
        </div>
    </div>

    {{-- Online Now --}}
    <div class="dash-card p-[22px] flex flex-col gap-4 min-h-[168px]">
        <div class="flex items-start justify-between">
            <span class="dash-ic dash-ic-green">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9.2"/><path d="m8.4 12 2.4 2.4 4.8-4.8"/>
                </svg>
            </span>
            <span class="flex items-center gap-1.5 text-xs font-bold text-[#5fdb9c]">
                <span class="dash-blip"></span> Live
            </span>
        </div>
        <div class="mt-auto flex flex-col gap-0.5">
            <div class="dash-num text-[42px] font-extrabold leading-none tracking-[-0.03em] [font-variant-numeric:tabular-nums]">{{ $onlineNow }}</div>
            <div class="dash-label text-sm font-semibold">Online Now</div>
        </div>
    </div>

    {{-- AI Conversations --}}
    <div class="dash-card p-[22px] flex flex-col gap-4 min-h-[168px]">
        <div class="flex items-start justify-between">
            <span class="dash-ic dash-ic-indigo">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 11.5a8 8 0 0 1-11.6 7.1L4 20l1.4-4.4A8 8 0 1 1 20 11.5Z"/>
                </svg>
            </span>
            <span class="dash-pill dash-pill-mute">{{ $todayConversations }} today</span>
        </div>
        <div class="mt-auto flex flex-col gap-0.5">
            <div class="dash-num text-[42px] font-extrabold leading-none tracking-[-0.03em] [font-variant-numeric:tabular-nums]">{{ number_format($totalConversations) }}</div>
            <div class="dash-label text-sm font-semibold">AI Conversations</div>
        </div>
    </div>

    {{-- Open Tickets --}}
    <div class="dash-card p-[22px] flex flex-col gap-4 min-h-[168px]">
        <div class="flex items-start justify-between">
            <span class="dash-ic dash-ic-amber">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.4"/>
                    <path d="m5.5 5.5 3.6 3.6M14.9 14.9l3.6 3.6M18.5 5.5l-3.6 3.6M9.1 14.9l-3.6 3.6"/>
                </svg>
            </span>
            @if($openTickets > 0)
            <a href="{{ route('support.index') }}" class="text-xs font-bold text-amber-500 hover:text-amber-400 transition-colors">View →</a>
            @endif
        </div>
        <div class="mt-auto flex flex-col gap-0.5">
            <div class="dash-num text-[42px] font-extrabold leading-none tracking-[-0.03em] [font-variant-numeric:tabular-nums]">{{ $openTickets }}</div>
            <div class="dash-label text-sm font-semibold">Open Tickets</div>
        </div>
    </div>

</div>

{{-- ── Row 2: Secondary / mini stat tiles ──────────────────────────────────── --}}
<div class="grid grid-cols-2 xl:grid-cols-4 gap-5 mb-5">

    <div class="dash-mini p-5 flex flex-col gap-2.5 min-h-[128px]">
        <div class="dash-label text-[13px] font-semibold">Total Users</div>
        <div class="dash-num text-[34px] font-extrabold leading-none tracking-[-0.03em] [font-variant-numeric:tabular-nums]">{{ number_format($totalUsers) }}</div>
        <div class="dash-muted mt-auto text-[12.5px] font-medium">
            <b class="dash-subnum">{{ $activeUsers }}</b> active · <b class="dash-subnum">{{ $inactiveUsers }}</b> inactive
        </div>
    </div>

    <div class="dash-mini p-5 flex flex-col gap-2.5 min-h-[128px]">
        <div class="dash-label text-[13px] font-semibold">Subscriptions</div>
        <div class="dash-num text-[34px] font-extrabold leading-none tracking-[-0.03em] [font-variant-numeric:tabular-nums]">{{ number_format($activeSubscriptions) }}</div>
        <div class="dash-muted mt-auto text-[12.5px] font-medium">active / trialing</div>
    </div>

    <div class="dash-mini p-5 flex flex-col gap-2.5 min-h-[128px]">
        <div class="dash-label text-[13px] font-semibold">AI Messages</div>
        <div class="dash-num text-[34px] font-extrabold leading-none tracking-[-0.03em] [font-variant-numeric:tabular-nums]">{{ number_format($totalMessages) }}</div>
        <div class="dash-muted mt-auto text-[12.5px] font-medium">total exchanged</div>
    </div>

    <div class="dash-mini p-5 flex flex-col gap-2.5 min-h-[128px]">
        <div class="dash-label text-[13px] font-semibold">Datasets</div>
        <div class="dash-num text-[34px] font-extrabold leading-none tracking-[-0.03em] [font-variant-numeric:tabular-nums]">{{ number_format($totalDatasets) }}</div>
        <div class="dash-muted mt-auto text-[12.5px] font-medium">uploaded by users</div>
    </div>

</div>

{{-- ── Lower zone: Chart + Quick Actions ───────────────────────────────────── --}}
<div class="dash-lower mb-5">

    {{-- Daily AI Conversations chart --}}
    <section class="dash-panel p-6">
        <div class="flex items-start justify-between mb-[22px]">
            <div>
                <h3 class="dash-heading text-[18px]">Daily AI Conversations</h3>
                <div class="dash-muted text-[12.5px] font-medium mt-1">Last 14 days</div>
            </div>
            <a href="{{ route('ai-logs.index') }}" class="dash-view-logs mt-0.5">
                View logs
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h13"/><path d="m13 6 6 6-6 6"/>
                </svg>
            </a>
        </div>

        @php
            $chartMax = max(max($chartData), 1);
            $yTicks = [
                $chartMax,
                (int) round($chartMax * 0.75),
                (int) round($chartMax * 0.5),
                (int) round($chartMax * 0.25),
                0,
            ];
        @endphp

        <div class="dash-chart">
            <div class="dash-chart-yaxis">
                @foreach($yTicks as $tick)<span>{{ $tick }}</span>@endforeach
            </div>
            <div class="dash-chart-plot">
                <div class="dash-chart-gridlines">
                    <span></span><span></span><span></span><span></span><span></span>
                </div>
                <div class="dash-chart-bars">
                    @foreach($chartData as $i => $val)
                    <div class="dash-bcol">
                        @if($val > 0)
                        <div class="dash-bar" style="height:{{ ($val / $chartMax * 100) }}%">
                            <span class="dash-tip">{{ $val }} on {{ $chartLabels[$i] }}</span>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
                <div class="dash-chart-xaxis">
                    @foreach($chartLabels as $label)<span>{{ $label }}</span>@endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Quick Actions --}}
    <aside class="dash-panel p-6">
        <h3 class="dash-heading text-[18px] mb-[22px]">Quick Actions</h3>
        <div class="flex flex-col gap-3">

            @if($isSuperAdmin || $user->hasPermissionTo('create_user'))
            <a href="{{ route('users.create') }}" class="dash-qa-row">
                <span class="dash-qa-ic dash-ic-indigo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="8" r="3.4"/><path d="M3 20c0-3.2 2.7-5.5 6-5.5"/>
                        <path d="M16 8h6M19 5v6"/>
                    </svg>
                </span>
                <span class="dash-heading text-[14.5px]">Add New User</span>
                <span class="dash-qa-arrow">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                </span>
            </a>
            @endif

            @if($isSuperAdmin)
            <a href="{{ route('support.index') }}" class="dash-qa-row">
                <span class="dash-qa-ic dash-ic-amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.4"/>
                        <path d="m5.5 5.5 3.6 3.6M14.9 14.9l3.6 3.6M18.5 5.5l-3.6 3.6M9.1 14.9l-3.6 3.6"/>
                    </svg>
                </span>
                <span class="dash-heading text-[14.5px]">Support Tickets</span>
                @if($openTickets > 0)
                <span class="ml-auto inline-flex items-center justify-center rounded-full bg-amber-400 text-white text-[10px] font-bold w-5 h-5">{{ $openTickets }}</span>
                @else
                <span class="dash-qa-arrow">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                </span>
                @endif
            </a>

            <a href="{{ route('ai-logs.index') }}" class="dash-qa-row">
                <span class="dash-qa-ic dash-ic-green">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>
                    </svg>
                </span>
                <span class="dash-heading text-[14.5px]">AI Usage Logs</span>
                <span class="dash-qa-arrow">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                </span>
            </a>

            <a href="{{ route('subscriptions.index') }}" class="dash-qa-row">
                <span class="dash-qa-ic dash-ic-indigo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3 10h18"/><path d="M7 15h4"/>
                    </svg>
                </span>
                <span class="dash-heading text-[14.5px]">Subscriptions</span>
                <span class="dash-qa-arrow">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                </span>
            </a>
            @endif

            @if($isSuperAdmin || $user->hasPermissionTo('consult_logs'))
            <a href="{{ route('audit-logs.index') }}" class="dash-qa-row">
                <span class="dash-qa-ic dash-ic-orange">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9 2 2 4-4"/>
                    </svg>
                </span>
                <span class="dash-heading text-[14.5px]">Audit Logs</span>
                <span class="dash-qa-arrow">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>
                </span>
            </a>
            @endif

        </div>
    </aside>

</div>

{{-- ── Row 4: Recent Users + Roles Overview ────────────────────────────────── --}}
<div class="grid grid-cols-1 gap-5 xl:grid-cols-3">

    {{-- Recent Users --}}
    <div class="xl:col-span-2 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <div>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white">Recent Users</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Latest registered users</p>
            </div>
            @if($isSuperAdmin || $user->hasPermissionTo('consult_user_list'))
            <a href="{{ route('users.index') }}" class="text-xs text-brand-500 hover:text-brand-600 font-medium">View all →</a>
            @endif
        </div>

        @if($recentUsers->isEmpty())
        <div class="flex flex-col items-center justify-center py-12 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">No users yet.</p>
        </div>
        @else
        <div class="divide-y divide-gray-100 dark:divide-gray-700">
            @foreach($recentUsers as $u)
            <div class="flex items-center gap-4 px-6 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                <div class="relative shrink-0">
                    <div class="h-9 w-9 overflow-hidden rounded-full border border-gray-200 dark:border-gray-600">
                        <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}" class="h-full w-full object-cover" />
                    </div>
                    <span class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full border-2 border-white dark:border-gray-800 {{ $u->isOnline() ? 'bg-green-500' : 'bg-gray-400' }}"></span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-800 dark:text-white truncate">{{ $u->name }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $u->email }}</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-xs text-gray-400">{{ $u->created_at->diffForHumans() }}</span>
                    <span class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-medium
                        {{ $u->status === 'active'
                            ? 'bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-400'
                            : 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400' }}">
                        {{ ucfirst($u->status) }}
                    </span>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Roles Overview --}}
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white">Roles Overview</h3>
            @if($isSuperAdmin || $user->hasPermissionTo('consult_roles_list'))
            <a href="{{ route('roles.index') }}" class="text-xs text-brand-500 hover:text-brand-600 font-medium">Manage →</a>
            @endif
        </div>
        @forelse($roles as $role)
        <div class="flex items-center justify-between py-2.5 border-b border-gray-100 dark:border-gray-700 last:border-0">
            <span class="text-sm text-gray-700 dark:text-gray-300 capitalize">{{ $role->name }}</span>
            <span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-700 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:text-gray-300">
                {{ $role->users_count }} {{ Str::plural('user', $role->users_count) }}
            </span>
        </div>
        @empty
        <p class="text-xs text-gray-400 text-center py-4">No roles created yet.</p>
        @endforelse

        <div class="mt-5 pt-4 border-t border-gray-100 dark:border-gray-700 space-y-3">
            <p class="text-xs font-semibold uppercase tracking-widest text-gray-400">App Usage</p>
            <div class="flex justify-between text-xs">
                <span class="text-gray-500 dark:text-gray-400">Total conversations</span>
                <span class="font-semibold text-gray-800 dark:text-white">{{ number_format($totalConversations) }}</span>
            </div>
            <div class="flex justify-between text-xs">
                <span class="text-gray-500 dark:text-gray-400">Total messages</span>
                <span class="font-semibold text-gray-800 dark:text-white">{{ number_format($totalMessages) }}</span>
            </div>
            <div class="flex justify-between text-xs">
                <span class="text-gray-500 dark:text-gray-400">Support tickets</span>
                <span class="font-semibold text-gray-800 dark:text-white">{{ $totalTickets }}</span>
            </div>
            <div class="flex justify-between text-xs">
                <span class="text-gray-500 dark:text-gray-400">Active subscriptions</span>
                <span class="font-semibold text-gray-800 dark:text-white">{{ $activeSubscriptions }}</span>
            </div>
            <div class="flex justify-between text-xs">
                <span class="text-gray-500 dark:text-gray-400">Datasets uploaded</span>
                <span class="font-semibold text-gray-800 dark:text-white">{{ $totalDatasets }}</span>
            </div>
        </div>
    </div>

</div>

@endsection
