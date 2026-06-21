@extends('layouts.app')

@section('content')

<div class="mb-5">
    <a href="{{ route('users.index') }}"
        class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Back to User Management
    </a>
</div>

<div class="max-w-lg">
    <div class="mb-6 flex items-center gap-4">
        <div class="h-12 w-12 overflow-hidden rounded-full border border-gray-200 dark:border-gray-600">
            <img src="{{ $editUser->avatar_url }}" alt="{{ $editUser->name }}" class="h-full w-full object-cover" />
        </div>
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white">{{ $editUser->name }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $editUser->email }}</p>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Joined {{ $editUser->created_at->format('M d, Y') }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6">

        <h3 class="text-sm font-semibold text-gray-800 dark:text-white mb-1">Change Role</h3>
        <p class="text-xs text-gray-500 dark:text-gray-400 mb-5">Only the role can be changed here. Personal information is managed by the user themselves.</p>

        @if($errors->any())
        <div class="mb-5 rounded-lg bg-red-50 p-3 text-sm text-red-600 dark:bg-red-900/20 dark:text-red-400">
            {{ $errors->first() }}
        </div>
        @endif

        <form method="POST" action="{{ route('users.update', $editUser) }}">
            @csrf @method('PUT')

            {{-- Current role info --}}
            <div class="mb-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-200 dark:border-gray-700 px-4 py-3">
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Current Role</p>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400 capitalize">
                    {{ $editUser->getRoleNames()->first() ?? '—' }}
                </span>
            </div>

            {{-- Role selector --}}
            <div class="mb-5">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    New Role <span class="text-red-500">*</span>
                </label>
                @if($roles->isEmpty())
                <div class="rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-700 dark:bg-yellow-900/20 dark:text-yellow-400 dark:border-yellow-700">
                    No roles available. <a href="{{ route('roles.create') }}" class="font-semibold underline">Create a role first</a>.
                </div>
                @else
                <select name="role"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 shadow-sm focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-600 dark:bg-gray-900 dark:text-white @error('role') border-red-500 @enderror">
                    <option value="">-- Select a role --</option>
                    @foreach($roles as $r)
                    <option value="{{ $r->name }}"
                        {{ old('role', $editUser->getRoleNames()->first()) === $r->name ? 'selected' : '' }}>
                        {{ ucfirst($r->name) }}
                        @if($r->permissions->count())
                            ({{ $r->permissions->count() }} permissions)
                        @endif
                    </option>
                    @endforeach
                </select>
                @endif
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('users.index') }}"
                    class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors">
                    Cancel
                </a>
                <button type="submit"
                    class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 transition-colors">
                    Update Role
                </button>
            </div>
        </form>
    </div>
</div>

@endsection