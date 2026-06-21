{{--
    resources/views/components/profile/profile-card.blade.php
    Full profile edit: name, email, phone, bio + avatar — all in one POST form.
--}}

@php $user = auth()->user(); @endphp

<div x-data="{ avatarPreview: '{{ $user->avatar_url }}' }">

    {{-- Success / Error flash --}}
    @if (session('status') === 'profile-updated')
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
            class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700 dark:bg-green-900/20 dark:text-green-400">
            Profile updated successfully.
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-600 dark:bg-red-900/20 dark:text-red-400">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('POST')

        <div class="mb-6 rounded-2xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800 p-5 lg:p-6">
            <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">

                {{-- Avatar preview + upload --}}
                <div class="flex w-full flex-col items-center gap-6 xl:flex-row">
                    <div class="relative cursor-pointer group"
                         onclick="document.getElementById('avatar-input').click()">
                        <div class="h-20 w-20 overflow-hidden rounded-full border border-gray-200 dark:border-gray-600">
                            <img :src="avatarPreview" alt="Avatar"
                                 class="h-full w-full object-cover" />
                        </div>
                        <div class="absolute inset-0 flex items-center justify-center rounded-full bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                    </div>
                    <input id="avatar-input" type="file" name="avatar" class="hidden" accept="image/*"
                           @change="
                               const f = $event.target.files[0];
                               if (f) avatarPreview = URL.createObjectURL(f);
                           " />

                    <div>
                        <h4 class="mb-1 text-center text-lg font-semibold text-gray-800 dark:text-white xl:text-left">
                            {{ $user->name }}
                        </h4>
                        <p class="text-center text-sm text-gray-500 dark:text-gray-400 xl:text-left">
                            {{ $user->bio ?? 'No bio yet' }}
                        </p>
                        <p class="mt-1 text-center text-xs text-gray-400 dark:text-gray-500 xl:text-left">
                            Click photo to change avatar
                        </p>
                    </div>
                </div>

                {{-- Save button top-right --}}
                <button type="submit"
                    class="shadow-theme-xs flex w-full items-center justify-center gap-2 rounded-full border border-brand-500 bg-brand-500 px-4 py-3 text-sm font-medium text-white hover:bg-brand-600 xl:inline-flex xl:w-auto">
                    Save Changes
                </button>
            </div>
        </div>

        {{-- Personal Information fields --}}
        <div class="mb-6 rounded-2xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800 p-5 lg:p-6">
            <h4 class="mb-5 text-lg font-semibold text-gray-800 dark:text-white">Personal Information</h4>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                {{-- First Name --}}
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        First Name
                    </label>
                    <input type="text" name="fname"
                        value="{{ old('fname', $user->first_name) }}"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-sm placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white
                        @error('fname') border-red-500 @enderror" />
                    @error('fname')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Last Name --}}
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Last Name
                    </label>
                    <input type="text" name="lname"
                        value="{{ old('lname', $user->last_name) }}"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-sm placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white
                        @error('lname') border-red-500 @enderror" />
                    @error('lname')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Email --}}
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Email Address
                    </label>
                    <input type="email" name="email"
                        value="{{ old('email', $user->email) }}"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-sm placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white
                        @error('email') border-red-500 @enderror" />
                    @error('email')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Phone --}}
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Phone
                    </label>
                    <input type="text" name="phone"
                        value="{{ old('phone', $user->phone) }}"
                        placeholder="+1 555 000 000"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-sm placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                {{-- Bio --}}
                <div class="lg:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Bio / Role
                    </label>
                    <input type="text" name="bio"
                        value="{{ old('bio', $user->bio) }}"
                        placeholder="e.g. Team Manager"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-sm placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>
            </div>

            {{-- Bottom save button --}}
            <div class="mt-6 flex justify-end">
                <button type="submit"
                    class="flex items-center gap-2 rounded-lg bg-brand-500 px-6 py-2.5 text-sm font-medium text-white hover:bg-brand-600">
                    Save Profile
                </button>
            </div>
        </div>

    </form>

    {{-- ── Two-Factor Authentication ─────────────────────────────────────────── --}}
    @if (session('status') === '2fa-updated')
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
            class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700 dark:bg-green-900/20 dark:text-green-400">
            Two-factor authentication {{ $user->two_factor_enabled ? 'enabled' : 'disabled' }}.
        </div>
    @endif

    <div x-data="{ enabled: {{ $user->two_factor_enabled ? 'true' : 'false' }}, loading: false }"
         class="mb-6 rounded-2xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800 p-5 lg:p-6">

        <div class="mb-5 flex items-start justify-between gap-4">
            <div>
                <h4 class="text-lg font-semibold text-gray-800 dark:text-white">Security</h4>
                <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                    Manage additional security settings for your account.
                </p>
            </div>
            <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-colors"
                 :class="enabled ? 'bg-green-50 dark:bg-green-500/10' : 'bg-gray-100 dark:bg-gray-700'">
                <svg class="h-5 w-5 transition-colors"
                     :class="enabled ? 'text-green-500' : 'text-gray-400 dark:text-gray-500'"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
        </div>

        <div class="flex items-center justify-between gap-4 rounded-xl border border-gray-100 p-4 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg transition-colors"
                     :class="enabled ? 'bg-brand-50 dark:bg-brand-500/10' : 'bg-gray-100 dark:bg-gray-700/60'">
                    <svg class="h-5 w-5 transition-colors"
                         :class="enabled ? 'text-brand-500' : 'text-gray-400 dark:text-gray-500'"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-800 dark:text-white">
                        Two-factor authentication
                    </p>
                    <p class="mt-0.5 text-xs transition-colors"
                       :class="enabled ? 'text-green-500 dark:text-green-400' : 'text-gray-400 dark:text-gray-500'">
                        <span x-show="enabled">Enabled — a code will be emailed on each login</span>
                        <span x-show="!enabled">Disabled — only your password is required</span>
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.2fa.toggle') }}" x-ref="twoFaForm">
                @csrf
                <button
                    type="button"
                    :disabled="loading"
                    @click="
                        enabled = !enabled;
                        loading = true;
                        $nextTick(() => $refs.twoFaForm.submit());
                    "
                    class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 focus:ring-offset-white dark:focus:ring-offset-gray-800 disabled:opacity-60 disabled:cursor-not-allowed"
                    :class="enabled ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-600'"
                    role="switch"
                    :aria-checked="enabled.toString()"
                    aria-label="Toggle two-factor authentication">
                    <span
                        class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                        :class="enabled ? 'translate-x-5' : 'translate-x-0'">
                    </span>
                </button>
            </form>
        </div>

        <p class="mt-3 text-xs text-gray-400 dark:text-gray-500">
            When enabled, you'll receive a 6-digit code at
            <span class="font-medium text-gray-500 dark:text-gray-400">{{ $user->email }}</span>
            each time you sign in.
        </p>
    </div>

    {{-- ── Notifications ─────────────────────────────────────────────────────── --}}
    @if (session('status') === 'notifications-updated')
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3000)"
            class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700 dark:bg-green-900/20 dark:text-green-400">
            Notifications {{ $user->notifications_enabled ? 'enabled' : 'disabled' }}.
        </div>
    @endif

    <div x-data="{ enabled: {{ $user->notifications_enabled ? 'true' : 'false' }}, loading: false }"
         class="mb-6 rounded-2xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800 p-5 lg:p-6">

        <div class="mb-5 flex items-start justify-between gap-4">
            <div>
                <h4 class="text-lg font-semibold text-gray-800 dark:text-white">Notifications</h4>
                <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                    Choose whether you receive in-app and email notifications.
                </p>
            </div>
            <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl transition-colors"
                 :class="enabled ? 'bg-green-50 dark:bg-green-500/10' : 'bg-gray-100 dark:bg-gray-700'">
                <svg class="h-5 w-5 transition-colors"
                     :class="enabled ? 'text-green-500' : 'text-gray-400 dark:text-gray-500'"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
            </div>
        </div>

        <div class="flex items-center justify-between gap-4 rounded-xl border border-gray-100 p-4 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg transition-colors"
                     :class="enabled ? 'bg-brand-50 dark:bg-brand-500/10' : 'bg-gray-100 dark:bg-gray-700/60'">
                    <svg class="h-5 w-5 transition-colors"
                         :class="enabled ? 'text-brand-500' : 'text-gray-400 dark:text-gray-500'"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-800 dark:text-white">
                        Receive notifications
                    </p>
                    <p class="mt-0.5 text-xs transition-colors"
                       :class="enabled ? 'text-green-500 dark:text-green-400' : 'text-gray-400 dark:text-gray-500'">
                        <span x-show="enabled">Enabled — you'll be notified of activity</span>
                        <span x-show="!enabled">Disabled — you won't receive notifications</span>
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.notifications.toggle') }}" x-ref="notifForm">
                @csrf
                <button
                    type="button"
                    :disabled="loading"
                    @click="
                        enabled = !enabled;
                        loading = true;
                        $nextTick(() => $refs.notifForm.submit());
                    "
                    class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 focus:ring-offset-white dark:focus:ring-offset-gray-800 disabled:opacity-60 disabled:cursor-not-allowed"
                    :class="enabled ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-600'"
                    role="switch"
                    :aria-checked="enabled.toString()"
                    aria-label="Toggle notifications">
                    <span
                        class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                        :class="enabled ? 'translate-x-5' : 'translate-x-0'">
                    </span>
                </button>
            </form>
        </div>
    </div>

</div>