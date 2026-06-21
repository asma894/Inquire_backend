@extends('layouts.app')

@section('content')

{{-- Header --}}
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">User Management</h1>
        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Manage admin and mobile users</p>
    </div>
    <a href="{{ route('users.create') }}"
        class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 transition-colors">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Add User
    </a>
</div>

@if(session('success'))
<div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3500)"
    class="mb-5 flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-700/30 dark:bg-green-900/20 dark:text-green-400">
    <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
    </svg>
    {{ session('success') }}
</div>
@endif

{{-- Tabs + Dataset --}}
<div x-data="{
    activeTab: 'admin',
    search: '',
    statusFilter: '',
    onlineFilter: '',
    perPage: 10,
    currentPage: 1,
    sortCol: 'name',
    sortDir: 'asc',

    adminUsers: {{ $adminUsers->map(fn($u) => [
        'id'            => $u->id,
        'name'          => $u->name,
        'bio'           => $u->bio ?? '',
        'email'         => $u->email,
        'phone'         => $u->phone ?? '',
        'status'        => $u->status,
        'role'          => $u->roles->first()?->name ?? '',
        'joined'        => $u->created_at->format('M d, Y'),
        'avatar'        => $u->avatar_url,
        'is_online'     => $u->isOnline(),
        'last_seen'     => $u->last_seen,
        'signup_method' => $u->signup_method,
        'toggle_url'    => route('users.toggle-status', $u),
        'edit_url'      => route('users.edit', $u),
        'delete_url'    => route('users.destroy', $u),
        'is_locked'     => $u->isLocked(),   
        'unlock_url'    => route('users.unlock', $u),
        'resend_credentials_url' => route('users.resend-credentials', $u),
    ])->values()->toJson() }},

    mobileUsers: {{ $mobileUsers->map(fn($u) => [
        'id'            => $u->id,
        'name'          => $u->name,
        'bio'           => $u->bio ?? '',
        'email'         => $u->email,
        'phone'         => $u->phone ?? '',
        'status'        => $u->status,
        'role'          => $u->roles->first()?->name ?? '',
        'joined'        => $u->created_at->format('M d, Y'),
        'avatar'        => $u->avatar_url,
        'is_online'     => $u->isOnline(),
        'last_seen'     => $u->last_seen,
        'signup_method' => $u->signup_method,
        'toggle_url'    => route('users.toggle-status', $u),
        'edit_url'      => route('users.edit', $u),
        'delete_url'    => route('users.destroy', $u),
    ])->values()->toJson() }},

    get users() {
        return this.activeTab === 'admin' ? this.adminUsers : this.mobileUsers;
    },
    get filtered() {
        let data = this.users;
        if (this.search) {
            const q = this.search.toLowerCase();
            data = data.filter(u =>
                u.name.toLowerCase().includes(q) ||
                u.email.toLowerCase().includes(q) ||
                u.phone.toLowerCase().includes(q) ||
                u.role.toLowerCase().includes(q) ||
                u.signup_method.toLowerCase().includes(q)
            );
        }
        if (this.statusFilter) data = data.filter(u => u.status === this.statusFilter);
        if (this.onlineFilter === 'online')  data = data.filter(u => u.is_online);
        if (this.onlineFilter === 'offline') data = data.filter(u => !u.is_online);
        data = data.slice().sort((a, b) => {
            const av = a[this.sortCol]?.toLowerCase() ?? '';
            const bv = b[this.sortCol]?.toLowerCase() ?? '';
            return this.sortDir === 'asc' ? av.localeCompare(bv) : bv.localeCompare(av);
        });
        return data;
    },
    get paginated() {
        const start = (this.currentPage - 1) * this.perPage;
        return this.filtered.slice(start, start + Number(this.perPage));
    },
    get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
    get pageNumbers() { const p = []; for (let i = 1; i <= this.totalPages; i++) p.push(i); return p; },
    get onlineCount() { return this.users.filter(u => u.is_online).length; },
    sort(col) {
        if (this.sortCol === col) this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
        else { this.sortCol = col; this.sortDir = 'asc'; }
        this.currentPage = 1;
    },
    switchTab(tab) {
        this.activeTab = tab;
        this.search = '';
        this.statusFilter = '';
        this.onlineFilter = '';
        this.currentPage = 1;
    },
    resetPage() { this.currentPage = 1; },
    csrfToken: '{{ csrf_token() }}',
    isSuperAdmin: {{ auth()->user()->isSuperAdmin() ? 'true' : 'false' }},
    async toggleStatus(user) {
        if (!confirm('Change status for ' + user.name + '?')) return;
        const res = await fetch(user.toggle_url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': this.csrfToken, 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_method=PATCH'
        });
        if (res.ok) {
            const idx = this.users.findIndex(u => u.id === user.id);
            if (idx !== -1) this.users[idx].status = this.users[idx].status === 'active' ? 'inactive' : 'active';
        }
    },
    async deleteUser(user) {
        if (!confirm('Delete ' + user.name + '? This cannot be undone.')) return;
        const res = await fetch(user.delete_url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': this.csrfToken, 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_method=DELETE'
        });
        if (res.ok) {
            if (this.activeTab === 'admin') this.adminUsers = this.adminUsers.filter(u => u.id !== user.id);
            else this.mobileUsers = this.mobileUsers.filter(u => u.id !== user.id);
            if (this.currentPage > this.totalPages) this.currentPage = this.totalPages;
        }
    },
    async unlockUser(user) {
        if (!confirm('Unlock ' + user.name + '\'s account?')) return;
        const res = await fetch(user.unlock_url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': this.csrfToken, 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_method=PATCH'
        });
        if (res.ok) {
            const idx = this.users.findIndex(u => u.id === user.id);
            if (idx !== -1) this.users[idx].is_locked = false;
        }
    },
    async resendCredentials(user) {
        if (!confirm('Send a new login password to ' + user.email + '? Any previous password in email will stop working.')) return;
        const res = await fetch(user.resend_credentials_url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': this.csrfToken },
        });
        if (res.ok) window.location.reload();
    },
    signupBadge(method) {
        const map = {
            google:  { label: 'Google',  cls: 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400' },
            twitter: { label: 'Twitter', cls: 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400' },
            admin:   { label: 'Admin',   cls: 'bg-purple-50 text-purple-700 dark:bg-purple-500/10 dark:text-purple-400' },
            email:   { label: 'Email',   cls: 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' },
        };
        return map[method] || map.email;
    }
}">

    {{-- ── Tabs ──────────────────────────────────────────────────────────────── --}}
    <div class="mb-5 flex items-center gap-1 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 p-1 w-fit">
        <button @click="switchTab('admin')"
            :class="activeTab === 'admin'
                ? 'bg-white dark:bg-gray-800 text-gray-800 dark:text-white shadow-sm'
                : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
            class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-all">
            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/>
            </svg>
            Admin Users
            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold"
                :class="activeTab === 'admin' ? 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-400'">
                {{ $adminUsers->count() }}
            </span>
        </button>
        <button @click="switchTab('mobile')"
            :class="activeTab === 'mobile'
                ? 'bg-white dark:bg-gray-800 text-gray-800 dark:text-white shadow-sm'
                : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
            class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-all">
            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                <path d="M8 9a3 3 0 100-6 3 3 0 000 6zM8 11a6 6 0 016 6H2a6 6 0 016-6zM16 7a1 1 0 10-2 0v1h-1a1 1 0 100 2h1v1a1 1 0 102 0v-1h1a1 1 0 100-2h-1V7z"/>
            </svg>
            Mobile Users
            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold"
                :class="activeTab === 'mobile' ? 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-400'">
                {{ $mobileUsers->count() }}
            </span>
        </button>
    </div>

    {{-- ── Online badge ──────────────────────────────────────────────────────── --}}
    <div class="mb-4 flex items-center gap-2">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 dark:bg-green-500/10 px-3 py-1 text-xs font-medium text-green-700 dark:text-green-400">
            <span class="h-2 w-2 rounded-full bg-green-500 animate-pulse"></span>
            <span x-text="onlineCount"></span> online now
        </span>
    </div>

    {{-- ── Toolbar ───────────────────────────────────────────────────────────── --}}
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xs">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
            </svg>
            <input type="text" x-model="search" @input="resetPage()"
                placeholder="Search users..."
                class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pl-9 pr-4 py-2 text-sm text-gray-700 dark:text-gray-200 placeholder:text-gray-400 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/20" />
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            <select x-model="onlineFilter" @change="resetPage()"
                class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-700 dark:text-gray-200 focus:border-brand-400 focus:outline-none">
                <option value="">All Users</option>
                <option value="online">🟢 Online</option>
                <option value="offline">⚫ Offline</option>
            </select>
            <select x-model="statusFilter" @change="resetPage()"
                class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-700 dark:text-gray-200 focus:border-brand-400 focus:outline-none">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <select x-model="perPage" @change="resetPage()"
                class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-gray-700 dark:text-gray-200 focus:border-brand-400 focus:outline-none">
                <option value="10">10 / page</option>
                <option value="25">25 / page</option>
                <option value="50">50 / page</option>
                <option value="100">100 / page</option>
            </select>
            <span class="text-xs text-gray-400 whitespace-nowrap">
                <span x-text="filtered.length"></span> result<span x-show="filtered.length !== 1">s</span>
            </span>
        </div>
    </div>

    {{-- ── Table ─────────────────────────────────────────────────────────────── --}}
    <div class="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40">
                        <th class="px-5 py-3.5 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            <button @click="sort('name')" class="flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200">
                                User
                                <span class="flex flex-col leading-none">
                                    <svg :class="sortCol==='name'&&sortDir==='asc'?'text-brand-500':'text-gray-300'" class="h-2.5 w-2.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 5l5 5H5z"/></svg>
                                    <svg :class="sortCol==='name'&&sortDir==='desc'?'text-brand-500':'text-gray-300'" class="h-2.5 w-2.5 rotate-180" fill="currentColor" viewBox="0 0 20 20"><path d="M10 5l5 5H5z"/></svg>
                                </span>
                            </button>
                        </th>
                        <th class="px-5 py-3.5 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            <button @click="sort('email')" class="flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200">
                                Email
                                <span class="flex flex-col leading-none">
                                    <svg :class="sortCol==='email'&&sortDir==='asc'?'text-brand-500':'text-gray-300'" class="h-2.5 w-2.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 5l5 5H5z"/></svg>
                                    <svg :class="sortCol==='email'&&sortDir==='desc'?'text-brand-500':'text-gray-300'" class="h-2.5 w-2.5 rotate-180" fill="currentColor" viewBox="0 0 20 20"><path d="M10 5l5 5H5z"/></svg>
                                </span>
                            </button>
                        </th>
                        <th class="px-5 py-3.5 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Phone</th>
                        <th class="px-5 py-3.5 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            <button @click="sort('status')" class="flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200">
                                Status
                                <span class="flex flex-col leading-none">
                                    <svg :class="sortCol==='status'&&sortDir==='asc'?'text-brand-500':'text-gray-300'" class="h-2.5 w-2.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 5l5 5H5z"/></svg>
                                    <svg :class="sortCol==='status'&&sortDir==='desc'?'text-brand-500':'text-gray-300'" class="h-2.5 w-2.5 rotate-180" fill="currentColor" viewBox="0 0 20 20"><path d="M10 5l5 5H5z"/></svg>
                                </span>
                            </button>
                        </th>
                        <th class="px-5 py-3.5 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Last Seen</th>
                        {{-- Show signup method only on mobile tab --}}
                        <th x-show="activeTab === 'mobile'" class="px-5 py-3.5 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Signup Via</th>
                        <th class="px-5 py-3.5 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            <button @click="sort('joined')" class="flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200">
                                Joined
                                <span class="flex flex-col leading-none">
                                    <svg :class="sortCol==='joined'&&sortDir==='asc'?'text-brand-500':'text-gray-300'" class="h-2.5 w-2.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 5l5 5H5z"/></svg>
                                    <svg :class="sortCol==='joined'&&sortDir==='desc'?'text-brand-500':'text-gray-300'" class="h-2.5 w-2.5 rotate-180" fill="currentColor" viewBox="0 0 20 20"><path d="M10 5l5 5H5z"/></svg>
                                </span>
                            </button>
                        </th>
                        <th class="px-5 py-3.5 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">

                    <template x-if="paginated.length === 0">
                        <tr>
                            <td colspan="8" class="px-5 py-14 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700">
                                        <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </div>
                                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">No users found</p>
                                    <p class="text-xs text-gray-400">Try adjusting your search or filters.</p>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <template x-for="user in paginated" :key="user.id">
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">

                            {{-- User + online dot --}}
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="relative shrink-0">
                                        <div class="h-9 w-9 overflow-hidden rounded-full border border-gray-200 dark:border-gray-600">
                                            <img :src="user.avatar" :alt="user.name" class="h-full w-full object-cover" />
                                        </div>
                                        <span class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full border-2 border-white dark:border-gray-800"
                                            :class="user.is_online ? 'bg-green-500' : 'bg-gray-400'"></span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-gray-800 dark:text-white" x-text="user.name"></p>
                                        <p class="truncate text-xs">
                                            <span x-show="user.role"
                                                class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-medium bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400 capitalize"
                                                x-text="user.role"></span>
                                            <span x-show="!user.role" class="text-gray-400" x-text="user.bio || '—'"></span>
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300 max-w-[180px] truncate" x-text="user.email"></td>
                            <td class="px-5 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap" x-text="user.phone || '—'"></td>

                            {{-- Status --}}
                           <td class="px-5 py-3 whitespace-nowrap">
                               <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                                  :class="user.status === 'active'
                                     ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                     : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400'">
                                  <span class="h-1.5 w-1.5 rounded-full" :class="user.status === 'active' ? 'bg-green-500' : 'bg-red-500'"></span>
                                  <span x-text="user.status.charAt(0).toUpperCase() + user.status.slice(1)"></span>
                               </span>
                               {{--  Locked badge --}}
                              <span x-show="user.is_locked"
                                 class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 ml-1">
                                  Locked
                              </span>
                            </td>

                            {{-- Last seen --}}
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 text-xs"
                                    :class="user.is_online ? 'text-green-500 font-medium' : 'text-gray-400 dark:text-gray-500'">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="user.is_online ? 'bg-green-500 animate-pulse' : 'bg-gray-400'"></span>
                                    <span x-text="user.last_seen"></span>
                                </span>
                            </td>

                            {{-- Signup method (mobile tab only) --}}
                            <td x-show="activeTab === 'mobile'" class="px-5 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="signupBadge(user.signup_method).cls"
                                    x-text="signupBadge(user.signup_method).label">
                                </span>
                            </td>

                            <td class="px-5 py-3 text-xs text-gray-400 dark:text-gray-500 whitespace-nowrap" x-text="user.joined"></td>

                            {{-- Actions --}}
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-2 whitespace-nowrap">
                                    <button @click="toggleStatus(user)"
                                        class="rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors"
                                        :class="user.status === 'active'
                                            ? 'border-orange-200 text-orange-600 hover:bg-orange-50 dark:border-orange-700/40 dark:text-orange-400'
                                            : 'border-green-200 text-green-600 hover:bg-green-50 dark:border-green-700/40 dark:text-green-400'"
                                        x-text="user.status === 'active' ? 'Deactivate' : 'Activate'">
                                    </button>
                                    <a :href="user.edit_url"
                                        class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors">
                                        Edit
                                    </a>
                                    <button @click="deleteUser(user)"
                                        class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-700/40 dark:text-red-400 transition-colors">
                                        Delete
                                    </button>
                                    <button x-show="activeTab === 'admin' && isSuperAdmin"
                                        @click="resendCredentials(user)"
                                        class="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-medium text-indigo-600 hover:bg-indigo-50 dark:border-indigo-700/40 dark:text-indigo-400 transition-colors">
                                        Resend login
                                    </button>
                                    <button x-show="user.is_locked && isSuperAdmin"
                                        @click="unlockUser(user)"
                                        class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 dark:border-blue-700/40 dark:text-blue-400 transition-colors">
                                        Unlock
                                  </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col gap-3 border-t border-gray-100 dark:border-gray-700 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-gray-400 dark:text-gray-500">
                Showing
                <span x-text="filtered.length === 0 ? 0 : (currentPage - 1) * perPage + 1"></span>–<span x-text="Math.min(currentPage * perPage, filtered.length)"></span>
                of <span x-text="filtered.length"></span> users
            </p>
            <div class="flex items-center gap-1">
                <button @click="currentPage = Math.max(1, currentPage - 1)" :disabled="currentPage === 1"
                    class="rounded-lg border border-gray-200 dark:border-gray-700 px-2.5 py-1.5 text-xs text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-40 disabled:cursor-not-allowed">
                    ← Prev
                </button>
                <template x-for="page in pageNumbers" :key="page">
                    <button @click="currentPage = page"
                        class="rounded-lg border px-2.5 py-1.5 text-xs font-medium transition-colors"
                        :class="currentPage === page
                            ? 'border-brand-500 bg-brand-500 text-white'
                            : 'border-gray-200 dark:border-gray-700 text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700'"
                        x-text="page">
                    </button>
                </template>
                <button @click="currentPage = Math.min(totalPages, currentPage + 1)" :disabled="currentPage === totalPages"
                    class="rounded-lg border border-gray-200 dark:border-gray-700 px-2.5 py-1.5 text-xs text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-40 disabled:cursor-not-allowed">
                    Next →
                </button>
            </div>
        </div>
    </div>

</div>

@endsection