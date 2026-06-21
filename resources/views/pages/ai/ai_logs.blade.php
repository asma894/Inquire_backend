@extends('layouts.app')

@section('title', $title)

@section('content')
<div>

{{-- ── Header ────────────────────────────────────────────────────────────── --}}
<div class="mb-6 flex items-center justify-between flex-wrap gap-3">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">AI Usage</h1>
        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Aggregate usage and quota tracking. User conversations are private and not viewable.</p>
    </div>
</div>

{{-- ── Stats Cards ──────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-7">

    {{-- Total Conversations --}}
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        <div class="flex items-center justify-between mb-3">
            <p class="text-xs font-semibold uppercase tracking-widest text-gray-400">Conversations</p>
            <div class="w-9 h-9 rounded-xl bg-indigo-500/10 flex items-center justify-center">
                <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
            </div>
        </div>
        <p class="text-3xl font-bold text-gray-800 dark:text-white">{{ number_format($totalConversations) }}</p>
        <p class="text-xs text-gray-400 mt-1">Total chat sessions</p>
    </div>

    {{-- Total Messages --}}
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        <div class="flex items-center justify-between mb-3">
            <p class="text-xs font-semibold uppercase tracking-widest text-gray-400">Messages</p>
            <div class="w-9 h-9 rounded-xl bg-green-500/10 flex items-center justify-center">
                <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                </svg>
            </div>
        </div>
        <p class="text-3xl font-bold text-gray-800 dark:text-white">{{ number_format($totalMessages) }}</p>
        <p class="text-xs text-gray-400 mt-1">Total messages exchanged</p>
    </div>

    {{-- Total Tokens --}}
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        <div class="flex items-center justify-between mb-3">
            <p class="text-xs font-semibold uppercase tracking-widest text-gray-400">Tokens Used</p>
            <div class="w-9 h-9 rounded-xl bg-amber-500/10 flex items-center justify-center">
                <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
        </div>
        <p class="text-3xl font-bold text-gray-800 dark:text-white">{{ $totalTokens }}</p>
        <p class="text-xs text-gray-400 mt-1">All-time tokens consumed</p>
    </div>

    {{-- Active Users (anonymous count) --}}
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        <div class="flex items-center justify-between mb-3">
            <p class="text-xs font-semibold uppercase tracking-widest text-gray-400">Active Users</p>
            <div class="w-9 h-9 rounded-xl bg-purple-500/10 flex items-center justify-center">
                <svg class="w-4 h-4 text-purple-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
        </div>
        <p class="text-3xl font-bold text-gray-800 dark:text-white">{{ number_format($activeUsers) }}</p>
        <p class="text-xs text-gray-400 mt-1">Users who have chatted</p>
    </div>

</div>

{{-- ── Provider breakdown + Model breakdown + Chart ─────────────────────────── --}}
<div class="grid grid-cols-1 lg:grid-cols-4 gap-4 mb-7">

    {{-- Provider breakdown --}}
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        <p class="text-xs font-semibold uppercase tracking-widest text-gray-400 mb-4">Provider Breakdown</p>
        @forelse($providerStats as $stat)
        @php
            $colors = [
                'groq'       => ['bg' => 'bg-orange-500'],
                'openrouter' => ['bg' => 'bg-purple-500'],
                'openai'     => ['bg' => 'bg-green-500'],
                'claude'     => ['bg' => 'bg-amber-500'],
                'gemini'     => ['bg' => 'bg-blue-500'],
            ];
            $color = $colors[$stat->provider] ?? ['bg' => 'bg-gray-500'];
            $pct   = $totalConversations > 0 ? round(($stat->count / $totalConversations) * 100) : 0;
        @endphp
        <div class="mb-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300 capitalize">{{ $stat->provider }}</span>
                <span class="text-xs text-gray-400">{{ number_format($stat->count) }} ({{ $pct }}%)</span>
            </div>
            <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-700">
                <div class="h-2 rounded-full {{ $color['bg'] }}" style="width: {{ $pct }}%"></div>
            </div>
        </div>
        @empty
        <p class="text-sm text-gray-400">No data yet.</p>
        @endforelse
    </div>

    {{-- Model breakdown --}}
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        <p class="text-xs font-semibold uppercase tracking-widest text-gray-400 mb-4">Model Breakdown</p>
        @forelse($modelStats as $stat)
        @php
            $totalModelMessages = $modelStats->sum('count');
            $pct = $totalModelMessages > 0 ? round(($stat->count / $totalModelMessages) * 100) : 0;
        @endphp
        <div class="mb-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 truncate max-w-[140px]" title="{{ $stat->model }}">
                    {{ $stat->model }}
                </span>
                <span class="text-xs text-gray-400 flex-shrink-0 ml-1">{{ number_format($stat->count) }} ({{ $pct }}%)</span>
            </div>
            <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-700">
                <div class="h-2 rounded-full bg-indigo-500" style="width: {{ $pct }}%"></div>
            </div>
            <p class="text-[10px] text-gray-400 mt-0.5">{{ number_format($stat->tokens) }} tokens</p>
        </div>
        @empty
        <p class="text-sm text-gray-400">No data yet.</p>
        @endforelse
    </div>

    {{-- Daily chart --}}
    <div class="lg:col-span-2 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        <p class="text-xs font-semibold uppercase tracking-widest text-gray-400 mb-4">Daily Conversations (Last 14 Days)</p>
        <canvas id="dailyChart" height="100"></canvas>
    </div>

</div>

{{-- ── Usage Limits per provider ───────────────────────────────────────────── --}}
<div class="mb-3 flex items-baseline justify-between">
    <h2 class="text-sm font-semibold uppercase tracking-widest text-gray-400">Usage Limits</h2>
    <span class="text-xs text-gray-400">Recorded by this app today (server time)</span>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mb-2">
    @forelse($quotas as $q)
    @php
        $tpd = $q['tpd'];
        $rpd = $q['rpd'];
        $tokPct = $tpd ? min(100, round($q['tokens_today'] / $tpd * 100)) : null;
        $reqPct = $rpd ? min(100, round($q['requests_today'] / $rpd * 100)) : null;
        $barColor = function (?int $pct) {
            if ($pct === null) return 'bg-gray-400';
            if ($pct >= 90) return 'bg-red-500';
            if ($pct >= 70) return 'bg-amber-500';
            return 'bg-emerald-500';
        };
        $providerColors = [
            'groq'       => 'bg-orange-500',
            'openrouter' => 'bg-purple-500',
            'openai'     => 'bg-green-500',
            'claude'     => 'bg-amber-500',
            'gemini'     => 'bg-blue-500',
            'deepseek'   => 'bg-indigo-500',
        ];
        $dot = $providerColors[$q['provider']] ?? 'bg-gray-500';
    @endphp
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
        {{-- Header --}}
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2 min-w-0">
                <span class="h-2.5 w-2.5 rounded-full {{ $dot }} flex-shrink-0"></span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-800 dark:text-white truncate">{{ $q['label'] }}</p>
                    <p class="text-[11px] text-gray-400 font-mono truncate" title="{{ $q['model'] }}">{{ $q['model'] }}</p>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1 flex-shrink-0">
                @if($q['is_active'])
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">ACTIVE</span>
                @elseif($q['is_fallback'])
                <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-500 dark:bg-gray-700 dark:text-gray-400">FALLBACK</span>
                @endif
            </div>
        </div>

        {{-- Tokens / day --}}
        <div class="mb-4">
            <div class="flex items-center justify-between mb-1">
                <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Tokens today</span>
                <span class="text-xs text-gray-400">
                    {{ number_format($q['tokens_today']) }}@if($tpd) / {{ number_format($tpd) }}@endif
                </span>
            </div>
            <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-700">
                <div class="h-2 rounded-full {{ $barColor($tokPct) }}" style="width: {{ $tokPct ?? 4 }}%"></div>
            </div>
            <p class="mt-1 text-[11px] {{ ($tokPct ?? 0) >= 90 ? 'text-red-500 font-semibold' : 'text-gray-400' }}">
                @if($tpd)
                    {{ number_format(max(0, $tpd - $q['tokens_today'])) }} left
                    @if(($tokPct ?? 0) >= 90) — almost exhausted @endif
                @else
                    No daily token limit set
                @endif
            </p>
        </div>

        {{-- Requests / day --}}
        <div class="mb-4">
            <div class="flex items-center justify-between mb-1">
                <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Requests today</span>
                <span class="text-xs text-gray-400">
                    {{ number_format($q['requests_today']) }}@if($rpd) / {{ number_format($rpd) }}@endif
                </span>
            </div>
            <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-700">
                <div class="h-2 rounded-full {{ $barColor($reqPct) }}" style="width: {{ $reqPct ?? 4 }}%"></div>
            </div>
            <p class="mt-1 text-[11px] {{ ($reqPct ?? 0) >= 90 ? 'text-red-500 font-semibold' : 'text-gray-400' }}">
                @if($rpd)
                    {{ number_format(max(0, $rpd - $q['requests_today'])) }} left
                @else
                    No daily request limit set
                @endif
            </p>
        </div>

        {{-- Per-minute reference --}}
        <div class="flex items-center gap-4 border-t border-gray-100 dark:border-gray-700 pt-3 text-[11px] text-gray-400">
            <span>Per-min cap:</span>
            <span>{{ $q['tpm'] ? number_format($q['tpm']).' tok' : '—' }}</span>
            <span>{{ $q['rpm'] ? $q['rpm'].' req' : '—' }}</span>
        </div>
    </div>
    @empty
    <p class="text-sm text-gray-400">No providers configured.</p>
    @endforelse
</div>

<p class="mb-7 text-[11px] text-gray-400">
    Limits are reference values from <span class="font-mono">config/ai_limits.php</span> — edit them to match your plan (free tier or paid).
    Provider quota windows may reset on a different schedule than server midnight.
</p>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('dailyChart');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [{
                label: 'Conversations',
                data: @json($chartData),
                backgroundColor: 'rgba(99, 102, 241, 0.7)',
                borderColor: 'rgba(99, 102, 241, 1)',
                borderWidth: 1,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, color: '#9ca3af' },
                    grid: { color: 'rgba(156,163,175,0.1)' },
                },
                x: {
                    ticks: { color: '#9ca3af' },
                    grid: { display: false },
                }
            }
        }
    });
}
</script>
@endpush
