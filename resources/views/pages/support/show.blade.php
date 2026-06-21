@extends('layouts.app')
@section('content')

<div class="space-y-6 max-w-5xl mx-auto">

    {{-- Back + Header --}}
    <div class="flex items-center gap-4">
        <a href="{{ route('support.index') }}"
            class="flex items-center justify-center w-9 h-9 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-gray-700 dark:hover:text-gray-200 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">#{{ $ticket->id }} — {{ $ticket->subject }}</h1>
            <p class="text-sm text-gray-400">
                Opened by <span class="font-medium text-gray-600 dark:text-gray-300">{{ $ticket->user->name }}</span>
                · {{ $ticket->created_at->diffForHumans() }}
            </p>
        </div>

        {{-- Live indicator --}}
        <div class="ml-auto flex items-center gap-2 rounded-full bg-green-50 dark:bg-green-500/10 px-3 py-1.5">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span>
            </span>
            <span class="text-xs font-semibold text-green-600 dark:text-green-400">Live</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Chat column --}}
        <div class="lg:col-span-2 flex flex-col gap-4">
            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Conversation</p>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $ticket->status_badge['class'] }}">
                        {{ $ticket->status_badge['label'] }}
                    </span>
                </div>

                {{-- Messages container --}}
                <div class="p-5 space-y-4 max-h-[500px] overflow-y-auto" id="chat-messages">
                    @foreach($ticket->messages as $message)
                    @php $isAdmin = $message->sender->signup_method === 'admin' || $message->sender->role === 'superadmin'; @endphp
                    <div class="flex {{ $isAdmin ? 'justify-end' : 'justify-start' }} gap-3" data-msg-id="{{ $message->id }}">
                        @if(!$isAdmin)
                        <img src="{{ $message->sender->avatar_url }}" class="w-8 h-8 rounded-full object-cover flex-shrink-0 mt-1">
                        @endif
                        <div class="max-w-sm">
                            <p class="text-xs font-semibold mb-1 {{ $isAdmin ? 'text-right text-blue-500' : 'text-gray-500 dark:text-gray-400' }}">
                                {{ $message->sender->name }}
                            </p>
                            <div class="rounded-2xl px-4 py-3 text-sm leading-relaxed
                                {{ $isAdmin
                                    ? 'bg-blue-600 text-white rounded-tr-sm'
                                    : 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white rounded-tl-sm' }}">
                                {{ $message->body }}
                            </div>
                            <p class="text-xs text-gray-400 mt-1 {{ $isAdmin ? 'text-right' : '' }}">
                                {{ $message->created_at->format('M d, H:i') }}
                            </p>
                        </div>
                        @if($isAdmin)
                        <img src="{{ $message->sender->avatar_url }}" class="w-8 h-8 rounded-full object-cover flex-shrink-0 mt-1">
                        @endif
                    </div>
                    @endforeach

                    @if($ticket->messages->isEmpty())
                    <p class="text-center text-sm text-gray-400 py-8" id="no-messages">No messages yet.</p>
                    @endif
                </div>

                {{-- Reply box --}}
                @if($ticket->status !== 'closed')
                <div class="border-t border-gray-100 dark:border-gray-700 p-4">
                    <form id="reply-form" action="{{ route('support.reply', $ticket) }}" method="POST">
                        @csrf
                        <div class="flex gap-3">
                            <textarea name="body" id="reply-body" rows="2" required
                                placeholder="Type your reply..."
                                class="flex-1 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-900 px-4 py-2.5 text-sm text-gray-900 dark:text-white resize-none focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            <button type="submit" id="reply-btn"
                                class="self-end h-10 px-5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
                                Send
                            </button>
                        </div>
                    </form>
                </div>
                @else
                <div class="border-t border-gray-100 dark:border-gray-700 p-4 text-center text-sm text-gray-400">
                    This ticket is closed.
                </div>
                @endif
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-4">

            {{-- User info --}}
            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5 space-y-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">User</p>
                <div class="flex items-center gap-3">
                    <img src="{{ $ticket->user->avatar_url }}" class="w-10 h-10 rounded-full object-cover">
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $ticket->user->name }}</p>
                        <p class="text-xs text-gray-400">{{ $ticket->user->email }}</p>
                    </div>
                </div>
            </div>

            {{-- Status --}}
            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5 space-y-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Status</p>
                <form action="{{ route('support.status', $ticket) }}" method="POST" class="flex gap-2">
                    @csrf @method('PATCH')
                    <select name="status"
                        class="flex-1 h-9 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-900 px-3 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="open"        @selected($ticket->status==='open')>Open</option>
                        <option value="in_progress" @selected($ticket->status==='in_progress')>In Progress</option>
                        <option value="closed"      @selected($ticket->status==='closed')>Closed</option>
                    </select>
                    <button type="submit"
                        class="h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                        Save
                    </button>
                </form>
            </div>

            {{-- Priority --}}
            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5 space-y-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Priority</p>
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $ticket->priority_badge['class'] }}">
                    {{ $ticket->priority_badge['label'] }}
                </span>
            </div>

            {{-- Assign --}}
            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5 space-y-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Assigned To</p>
                <form action="{{ route('support.assign', $ticket) }}" method="POST" class="flex gap-2">
                    @csrf @method('PATCH')
                    <select name="assigned_to"
                        class="flex-1 h-9 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-900 px-3 text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Unassigned</option>
                        @foreach($admins as $admin)
                        <option value="{{ $admin->id }}" @selected($ticket->assigned_to === $admin->id)>{{ $admin->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                        Save
                    </button>
                </form>
            </div>

            {{-- Delete --}}
            <form action="{{ route('support.destroy', $ticket) }}" method="POST"
                onsubmit="return confirm('Delete this ticket permanently?')">
                @csrf @method('DELETE')
                <button type="submit"
                    class="w-full h-10 rounded-xl border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 text-sm font-semibold hover:bg-red-50 dark:hover:bg-red-900/20 transition">
                    Delete Ticket
                </button>
            </form>
        </div>
    </div>
</div>

@if(session('success'))
<div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
    class="fixed bottom-6 right-6 z-50 rounded-xl bg-green-600 px-5 py-3 text-sm font-semibold text-white shadow-lg">
    {{ session('success') }}
</div>
@endif

@endsection

@push('scripts')
<script>
(function () {
    const chatBox = document.getElementById('chat-messages');
    const MY_ID   = {{ auth()->id() }};
    const CSRF    = document.querySelector('meta[name="csrf-token"]').content;
    const TICKET  = {{ $ticket->id }};
    const MY_NAME = @json(auth()->user()?->name ?? 'Admin');

    // ── Deduplication ─────────────────────────────────────────────────────────
    const seen = new Set();
    document.querySelectorAll('[data-msg-id]').forEach(el => seen.add(+el.dataset.msgId));
    let lastId = seen.size ? Math.max(...seen) : 0;

    if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

    // ── Render a message bubble ───────────────────────────────────────────────
    function appendMessage(data) {
        if (seen.has(data.id)) return;
        seen.add(data.id);
        if (data.id > 0 && data.id > lastId) lastId = data.id;

        const noMsg = document.getElementById('no-messages');
        if (noMsg) noMsg.remove();

        const isAdmin = data.is_admin;
        const wrapper = document.createElement('div');
        wrapper.className = `flex ${isAdmin ? 'justify-end' : 'justify-start'} gap-3`;
        wrapper.dataset.msgId = data.id;

        wrapper.innerHTML = isAdmin ? `
            <div class="max-w-sm">
                <p class="text-xs font-semibold mb-1 text-right text-blue-500">${data.sender}</p>
                <div class="rounded-2xl rounded-tr-sm px-4 py-3 text-sm leading-relaxed bg-blue-600 text-white">${data.body}</div>
                <p class="text-xs text-gray-400 mt-1 text-right">${data.created_at}</p>
            </div>
        ` : `
            <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-600 flex items-center justify-center flex-shrink-0 mt-1 text-xs font-bold text-gray-500">
                ${data.sender.charAt(0).toUpperCase()}
            </div>
            <div class="max-w-sm">
                <p class="text-xs font-semibold mb-1 text-gray-500 dark:text-gray-400">${data.sender}</p>
                <div class="rounded-2xl rounded-tl-sm px-4 py-3 text-sm leading-relaxed bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white">${data.body}</div>
                <p class="text-xs text-gray-400 mt-1">${data.created_at}</p>
            </div>
        `;

        chatBox.appendChild(wrapper);
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    // ── Polling ───────────────────────────────────────────────────────────────
    let pollTimer = null;

    async function poll() {
        try {
            const res = await fetch(`/support/${TICKET}/poll?after=${lastId}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            });
            if (res.status === 401 || res.status === 403) {
                console.warn('[support poll] auth error', res.status, '— stopping poll');
                clearInterval(pollTimer);
                return;
            }
            if (!res.ok) {
                console.warn('[support poll] non-OK response:', res.status);
                return;
            }
            const data = await res.json();
            const messages = data.messages ?? [];
            messages.forEach(m => {
                if (m.sender_id !== MY_ID) appendMessage(m);
                else if (!seen.has(m.id)) {
                    seen.add(m.id);
                    if (m.id > lastId) lastId = m.id;
                }
            });
        } catch (err) {
            console.warn('[support poll] error:', err);
        }
    }

    // Poll immediately then every 3s
    poll();
    pollTimer = setInterval(poll, 3000);

    // ── WebSocket via Echo ────────────────────────────────────────────────────
    if (window.Echo) {
        try {
            window.Echo.private(`support.ticket.${TICKET}`)
                .listen('.message.sent', e => {
                    if (e.sender_id !== MY_ID) appendMessage(e);
                });
        } catch (_) {}
    }

    // ── Reply form ────────────────────────────────────────────────────────────
    const form    = document.getElementById('reply-form');
    const bodyEl  = document.getElementById('reply-body');
    const sendBtn = document.getElementById('reply-btn');

    if (form) {
        form.addEventListener('submit', async (evt) => {
            evt.preventDefault();
            const body = bodyEl.value.trim();
            if (!body) return;

            sendBtn.disabled = true;
            sendBtn.textContent = '...';

            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'Accept': 'application/json',
                },
                body: new URLSearchParams({ body }),
            });

            if (res.ok) {
                const tmpId = -(Date.now());
                const now   = new Date();
                const pad   = n => String(n).padStart(2, '0');
                appendMessage({
                    id:         tmpId,
                    body,
                    sender:     MY_NAME,
                    is_admin:   true,
                    created_at: `${now.toLocaleString('en',{month:'short'})} ${now.getDate()}, ${pad(now.getHours())}:${pad(now.getMinutes())}`,
                });
                bodyEl.value = '';
                await poll();
            }

            sendBtn.disabled = false;
            sendBtn.textContent = 'Send';
        });
    }
})();
</script>
@endpush