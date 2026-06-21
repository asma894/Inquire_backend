@extends('layouts.app')

@section('content')

<div class="mb-4 flex items-center justify-between">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white">User Online Status</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Live activity and last-seen timestamps for all users</p>
    </div>
    <a href="{{ route('users.index') }}"
       class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors">
        &larr; All Users
    </a>
</div>

<div class="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40">
                    <th class="px-5 py-4 font-medium text-gray-500 dark:text-gray-400">User</th>
                    <th class="px-5 py-4 font-medium text-gray-500 dark:text-gray-400">Status</th>
                    <th class="px-5 py-4 font-medium text-gray-500 dark:text-gray-400">Last Seen</th>
                    <th class="px-5 py-4 font-medium text-gray-500 dark:text-gray-400">Signup</th>
                    <th class="px-5 py-4 font-medium text-gray-500 dark:text-gray-400">Account</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($users as $user)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                    {{-- Name + avatar --}}
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="relative h-9 w-9 shrink-0">
                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                                     class="h-9 w-9 rounded-full object-cover border border-gray-200 dark:border-gray-600" />
                                <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-white dark:border-gray-800
                                    {{ $user->is_currently_online ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                            </div>
                            <div>
                                <p class="font-medium text-gray-800 dark:text-white">{{ $user->name }}</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500">{{ $user->email }}</p>
                            </div>
                        </div>
                    </td>

                    {{-- Online / offline --}}
                    <td class="px-5 py-4">
                        @if($user->is_currently_online)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-green-500 animate-pulse"></span>
                                Online
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>
                                Offline
                            </span>
                        @endif
                    </td>

                    {{-- Last seen --}}
                    <td class="px-5 py-4 text-sm {{ $user->last_seen_text === 'Online' ? 'text-green-600 dark:text-green-400 font-medium' : 'text-gray-500 dark:text-gray-400' }}">
                        {{ $user->last_seen_text }}
                    </td>

                    {{-- Signup method --}}
                    <td class="px-5 py-4">
                        @php $badge = $user->signup_method_badge; @endphp
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badge['color'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </td>

                    {{-- Account status --}}
                    <td class="px-5 py-4">
                        <div class="flex flex-wrap gap-1.5">
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium
                                {{ $user->status === 'active'
                                    ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                    : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
                                {{ ucfirst($user->status) }}
                            </span>
                            @if($user->isLocked())
                                <span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                    Locked
                                </span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-5 py-12 text-center text-sm text-gray-400 dark:text-gray-500">
                        No users found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
    <div class="border-t border-gray-100 dark:border-gray-700 px-5 py-4">
        {{ $users->links() }}
    </div>
    @endif
</div>

@endsection
