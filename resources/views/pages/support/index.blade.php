@extends('layouts.app')
@section('content')

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Support</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage user support tickets</p>
        </div>
    </div>

    {{-- Stats row --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        @foreach([
            ['label'=>'Open',        'value'=>$totalOpen,        'color'=>'blue'],
            ['label'=>'In Progress', 'value'=>$totalInProgress,  'color'=>'yellow'],
            ['label'=>'Closed',      'value'=>$totalClosed,      'color'=>'gray'],
            ['label'=>'Unread',      'value'=>$totalUnread,      'color'=>'red'],
        ] as $stat)
        <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">{{ $stat['label'] }}</p>
            <p class="mt-1 text-3xl font-bold text-gray-900 dark:text-white">{{ $stat['value'] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <input type="text" name="search" value="{{ request('search') }}"
            placeholder="Search subject or user..."
            class="h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 w-64">

        <select name="status"
            class="h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">All Statuses</option>
            <option value="open"        @selected(request('status')==='open')>Open</option>
            <option value="in_progress" @selected(request('status')==='in_progress')>In Progress</option>
            <option value="closed"      @selected(request('status')==='closed')>Closed</option>
        </select>

        <select name="priority"
            class="h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">All Priorities</option>
            <option value="high"   @selected(request('priority')==='high')>High</option>
            <option value="medium" @selected(request('priority')==='medium')>Medium</option>
            <option value="low"    @selected(request('priority')==='low')>Low</option>
        </select>

        <button type="submit"
            class="h-10 px-5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
            Filter
        </button>
        @if(request()->hasAny(['search','status','priority']))
        <a href="{{ route('support.index') }}"
            class="h-10 px-5 rounded-xl border border-gray-200 dark:border-gray-700 text-sm font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 flex items-center transition">
            Clear
        </a>
        @endif
    </form>

    {{-- Table --}}
    <div class="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-900/50">
                <tr>
                    @foreach(['#','User','Subject','Priority','Status','Unread','Last Update',''] as $h)
                    <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        {{ $h }}
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                @forelse($tickets as $ticket)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                    <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400">#{{ $ticket->id }}</td>
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <img src="{{ $ticket->user->avatar_url }}" class="w-8 h-8 rounded-full object-cover">
                            <div>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $ticket->user->name }}</p>
                                <p class="text-xs text-gray-400">{{ $ticket->user->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-900 dark:text-white max-w-xs truncate">{{ $ticket->subject }}</td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $ticket->priority_badge['class'] }}">
                            {{ $ticket->priority_badge['label'] }}
                        </span>
                    </td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $ticket->status_badge['class'] }}">
                            {{ $ticket->status_badge['label'] }}
                        </span>
                    </td>
                    <td class="px-5 py-4 text-center">
                        @if($ticket->unread_count > 0)
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-red-500 text-white text-xs font-bold">
                            {{ $ticket->unread_count }}
                        </span>
                        @else
                        <span class="text-gray-400 text-sm">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-400">{{ $ticket->updated_at->diffForHumans() }}</td>
                    <td class="px-5 py-4">
                        <a href="{{ route('support.show', $ticket) }}"
                            class="inline-flex items-center gap-1 rounded-lg bg-blue-600 hover:bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white transition">
                            View
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-5 py-12 text-center text-gray-400 dark:text-gray-500">
                        No tickets found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div>{{ $tickets->links() }}</div>

</div>

@if(session('success'))
<div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
    class="fixed bottom-6 right-6 z-50 rounded-xl bg-green-600 px-5 py-3 text-sm font-semibold text-white shadow-lg">
    {{ session('success') }}
</div>
@endif

@push('scripts')
<script>
    // Reload the ticket list every 5 seconds to show new tickets/messages
    setInterval(() => {
        fetch(window.location.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newTable = doc.querySelector('tbody');
            const oldTable = document.querySelector('tbody');
            if (newTable && oldTable) oldTable.innerHTML = newTable.innerHTML;

            // Update stats
            ['open','in_progress','closed','unread'].forEach((_, i) => {
                const newStats = doc.querySelectorAll('.text-3xl');
                const oldStats = document.querySelectorAll('.text-3xl');
                if (newStats[i] && oldStats[i]) {
                    oldStats[i].textContent = newStats[i].textContent;
                }
            });
        })
        .catch(() => {});
    }, 5000);
</script>
@endpush
@endsection