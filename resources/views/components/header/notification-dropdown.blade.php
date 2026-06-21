@php
    use App\Models\AdminNotification;
    use App\Models\AppNotification;

    $userId = auth()->id();

    // Old admin notifications (signups, approvals, etc.)
    $adminNotifications = AdminNotification::with('user')
        ->latest()
        ->take(5)
        ->get();

    // New app notifications (support messages, failed logins, etc.)
    $appNotifications = AppNotification::where('user_id', $userId)
        ->latest()
        ->take(5)
        ->get();

    // Merge and sort by created_at
    $notifications = $adminNotifications->map(fn($n) => (object)[
        'id'         => 'admin_' . $n->id,
        'type'       => $n->type,
        'title'      => ucfirst(str_replace('_', ' ', $n->type)),
        'body'       => $n->message,
        'action_url' => null,
        'is_read'    => $n->is_read,
        'time_ago'   => $n->time_ago ?? $n->created_at?->diffForHumans() ?? '—',
        'avatar'     => $n->user?->avatar_url ?? null,
        'source'     => 'admin',
    ])->concat($appNotifications->map(fn($n) => (object)[
        'id'         => 'app_' . $n->id,
        'type'       => $n->type,
        'title'      => $n->title,
        'body'       => $n->body,
        'action_url' => $n->action_url,
        'is_read'    => $n->is_read,
        'time_ago'   => $n->created_at->diffForHumans(),
        'avatar'     => null,
        'source'     => 'app',
    ]))->sortByDesc('time_ago')->values();

    $unreadCount = AdminNotification::where('is_read', false)->count()
        + AppNotification::where('user_id', $userId)->where('is_read', false)->count();
@endphp

<div class="relative"
    x-data="{ isOpen: false }"
    @click.away="isOpen = false"
    style="position: relative;">

    {{-- Bell button --}}
    <button
        class="relative flex items-center justify-center text-gray-500 dark:text-gray-400 transition-colors bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 h-11 w-11"
        style="overflow: visible;"
        @click="isOpen = !isOpen"
        aria-label="Notifications">
        <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M10 2a6 6 0 00-6 6v1.5c0 .414-.168.789-.44 1.06L2.22 11.9A1 1 0 003 13.5h14a1 1 0 00.78-1.6l-1.34-1.34A1.5 1.5 0 0116 9.5V8a6 6 0 00-6-6zm0 16a2 2 0 01-2-2h4a2 2 0 01-2 2z"/>
        </svg>

        @if($unreadCount > 0)
        <span style="position: absolute; top: -6px; right: -6px; min-width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; border-radius: 9999px; background: #3b82f6; color: white; font-size: 10px; font-weight: 700; line-height: 1; padding: 0 4px; border: 2px solid white; z-index: 10;">
            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
        </span>
        @endif
    </button>

    {{-- Dropdown panel --}}
    <div
        x-show="isOpen"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-1"
        class="absolute right-0 mt-2 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl"
        style="display:none; width:360px; top:100%; z-index:999999;">

        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 px-4 py-3">
            <div class="flex items-center gap-2">
                <span class="text-sm font-semibold text-gray-800 dark:text-white">Notifications</span>
                @if($unreadCount > 0)
                <span class="inline-flex items-center rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700 dark:bg-blue-500/20 dark:text-blue-400">
                    {{ $unreadCount }} new
                </span>
                @endif
            </div>
            @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                @csrf
                <button type="submit" class="text-xs font-medium text-blue-500 hover:text-blue-600 dark:text-blue-400">
                    Mark all read
                </button>
            </form>
            @endif
        </div>

        {{-- List --}}
        <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700/50">
            @forelse($notifications as $notification)
            @php
                $typeConfig = [
                    // Admin notification types
                    'new_signup'          => ['color' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400',  'icon' => '👤'],
                    'account_approved'    => ['color' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',    'icon' => '✅'],
                    'account_rejected'    => ['color' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',            'icon' => '❌'],
                    'account_deactivated' => ['color' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400','icon' => '🚫'],
                    'account_activated'   => ['color' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',    'icon' => '✅'],
                    // App notification types
                    'new_support_message' => ['color' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',        'icon' => '💬'],
                    'failed_login'        => ['color' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',            'icon' => '⚠️'],
                    'admin_replied'       => ['color' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400','icon' => '💬'],
                ];
                $cfg   = $typeConfig[$notification->type] ?? ['color' => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'icon' => '🔔'];
                $label = ucfirst(str_replace('_', ' ', $notification->type));
            @endphp

            <div class="flex items-start gap-3 px-4 py-3 transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/30
                {{ !$notification->is_read ? 'bg-blue-50/40 dark:bg-blue-500/5' : '' }}">

                {{-- Icon --}}
                <div class="relative shrink-0">
                    <div class="h-9 w-9 overflow-hidden rounded-full border border-gray-200 dark:border-gray-600 flex items-center justify-center text-base
                        {{ $notification->avatar ? '' : 'bg-gray-100 dark:bg-gray-700' }}">
                        @if($notification->avatar)
                            <img src="{{ $notification->avatar }}" class="h-full w-full object-cover"/>
                        @else
                            {{ $cfg['icon'] }}
                        @endif
                    </div>
                    @if(!$notification->is_read)
                    <span class="absolute -top-0.5 -right-0.5 h-2 w-2 rounded-full border border-white dark:border-gray-800 bg-blue-500"></span>
                    @endif
                </div>

                {{-- Content --}}
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-gray-800 dark:text-white mb-0.5">{{ $notification->title }}</p>
                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300 line-clamp-2">
                        {{ $notification->body }}
                    </p>
                    <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                        <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $cfg['color'] }}">
                            {{ $label }}
                        </span>
                        <span class="text-[11px] text-gray-400 dark:text-gray-500">{{ $notification->time_ago }}</span>
                    </div>
                    @if($notification->action_url)
                    <a href="{{ $notification->action_url }}"
                        class="mt-1 inline-flex text-[11px] font-medium text-blue-500 hover:text-blue-600">
                        View →
                    </a>
                    @endif
                </div>
            </div>
            @empty
            <div class="flex flex-col items-center justify-center py-10 text-center">
                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700">
                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">No notifications</p>
                <p class="text-xs text-gray-400 dark:text-gray-500">You're all caught up!</p>
            </div>
            @endforelse
        </div>

        {{-- Footer --}}
        @if($notifications->count() > 0)
        <div class="border-t border-gray-100 dark:border-gray-700 px-4 py-2.5 flex justify-between">
            <a href="{{ route('support.index') }}"
                class="text-xs font-medium text-blue-500 hover:text-blue-600 dark:text-blue-400">
                Support tickets →
            </a>
            @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('users.index') }}"
                class="text-xs font-medium text-blue-500 hover:text-blue-600 dark:text-blue-400">
                Pending approvals →
            </a>
            @endif
        </div>
        @endif
    </div>
</div>