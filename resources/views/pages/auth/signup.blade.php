@extends('layouts.fullscreen-layout')

@section('content')
    <div class="relative z-1 bg-white dark:bg-gray-900 p-6 sm:p-0">
        <div class="flex h-screen w-full flex-col justify-center sm:p-0 lg:flex-row">

            <!-- Form -->
            <div class="flex w-full flex-1 flex-col lg:w-1/2">
                <div class="mx-auto w-full max-w-md pt-5 sm:py-10">
                    <a href="/"
                        class="inline-flex items-center text-sm text-gray-500 transition-colors hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                        <svg class="stroke-current" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M12.7083 5L7.5 10.2083L12.7083 15.4167" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Back to dashboard
                    </a>
                </div>

                <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
                    <div class="mb-5 sm:mb-8">
                        <h1 class="text-title-sm sm:text-title-md mb-2 font-semibold text-gray-800 dark:text-white">
                            Sign Up
                        </h1>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Enter your details to create an account!
                        </p>
                    </div>

                    <form method="POST" action="{{ route('signup.post') }}">
                        @csrf
                        <div class="space-y-5">

                            {{-- Errors --}}
                            @if ($errors->any())
                                <div class="rounded-lg bg-red-50 p-3 text-sm text-red-600 dark:bg-red-900/20 dark:text-red-400">
                                    <ul class="list-disc list-inside space-y-1">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                        First Name<span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="fname" value="{{ old('fname') }}"
                                        placeholder="Enter your first name"
                                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-white/30" />
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                        Last Name<span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="lname" value="{{ old('lname') }}"
                                        placeholder="Enter your last name"
                                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-white/30" />
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                    Email<span class="text-red-500">*</span>
                                </label>
                                <input type="email" name="email" value="{{ old('email') }}"
                                    placeholder="Enter your email"
                                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-white/30" />
                            </div>

                            <!-- Password with strength indicator -->
                            <div x-data="{
                                showPassword: false,
                                password: '',
                                get strength() {
                                    let score = 0;
                                    if (this.password.length >= 8)          score++;
                                    if (/[A-Z]/.test(this.password))        score++;
                                    if (/[a-z]/.test(this.password))        score++;
                                    if (/[0-9]/.test(this.password))        score++;
                                    if (/[^A-Za-z0-9]/.test(this.password)) score++;
                                    return score;
                                },
                                get strengthLabel() {
                                    if (this.strength <= 1) return 'Very Weak';
                                    if (this.strength === 2) return 'Weak';
                                    if (this.strength === 3) return 'Fair';
                                    if (this.strength === 4) return 'Strong';
                                    return 'Very Strong';
                                },
                                get strengthColor() {
                                    if (this.strength <= 1) return 'bg-red-500';
                                    if (this.strength === 2) return 'bg-orange-500';
                                    if (this.strength === 3) return 'bg-yellow-500';
                                    if (this.strength === 4) return 'bg-blue-500';
                                    return 'bg-green-500';
                                }
                            }">
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                    Password<span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <input :type="showPassword ? 'text' : 'password'"
                                        name="password"
                                        x-model="password"
                                        placeholder="Enter your password"
                                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pr-11 pl-4 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-white/30" />
                                    <span @click="showPassword = !showPassword"
                                        class="absolute top-1/2 right-4 z-30 -translate-y-1/2 cursor-pointer text-gray-500 dark:text-gray-400">
                                        <svg x-show="!showPassword" class="fill-current" width="20" height="20" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 13.862A3.862 3.862 0 1 1 10 6.138a3.862 3.862 0 0 1 0 7.724zm0-9.224C6.2 4.638 3 7.01 2 10c1 2.99 4.2 5.362 8 5.362S17 12.99 18 10c-1-2.99-4.2-5.362-8-5.362z" clip-rule="evenodd"/>
                                        </svg>
                                        <svg x-show="showPassword" class="fill-current" width="20" height="20" viewBox="0 0 20 20">
                                            <path d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l14.5 14.5a.75.75 0 1 0 1.06-1.06l-1.76-1.76A8.67 8.67 0 0 0 18 10c-1-2.99-4.2-5.362-8-5.362a8.6 8.6 0 0 0-3.9.92L3.28 2.22zM10 5.638a4.362 4.362 0 0 1 3.11 7.42l-1.1-1.1a2.862 2.862 0 0 0-3.93-3.93L6.98 6.93A4.35 4.35 0 0 1 10 5.638zM6.89 8.75l1.1 1.1a2.862 2.862 0 0 0 3.26 3.26l1.1 1.1A4.362 4.362 0 0 1 6.89 8.75z"/>
                                        </svg>
                                    </span>
                                </div>

                                {{-- Strength bar --}}
                                <div x-show="password.length > 0" class="mt-2 space-y-1">
                                    <div class="flex gap-1">
                                        <template x-for="i in 5" :key="i">
                                            <div class="h-1.5 flex-1 rounded-full transition-colors duration-300"
                                                :class="i <= strength ? strengthColor : 'bg-gray-200 dark:bg-gray-700'">
                                            </div>
                                        </template>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Strength: <span class="font-semibold" x-text="strengthLabel"></span>
                                        <span class="ml-2 text-gray-400">— min 8 chars, uppercase, lowercase, number, symbol</span>
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                    Confirm Password<span class="text-red-500">*</span>
                                </label>
                                <input type="password" name="password_confirmation"
                                    placeholder="Re-enter your password"
                                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-white/30" />
                            </div>

                            <div>
                                <div x-data="{ checkboxToggle: false }">
                                    <label for="checkboxLabelOne"
                                        class="flex cursor-pointer items-start text-sm font-normal text-gray-700 select-none dark:text-gray-400">
                                        <div class="relative">
                                            <input type="checkbox" id="checkboxLabelOne" class="sr-only" @change="checkboxToggle = !checkboxToggle" />
                                            <div :class="checkboxToggle ? 'border-brand-500 bg-brand-500' : 'bg-transparent border-gray-300 dark:border-gray-700'"
                                                class="mr-3 flex h-5 w-5 items-center justify-center rounded-md border-[1.25px]">
                                                <span :class="checkboxToggle ? '' : 'opacity-0'">
                                                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                                                        <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7" stroke="white" stroke-width="1.94437" stroke-linecap="round" stroke-linejoin="round" />
                                                    </svg>
                                                </span>
                                            </div>
                                        </div>
                                        <p class="inline-block font-normal text-gray-500 dark:text-gray-400">
                                            By creating an account means you agree to the
                                            <span class="text-gray-800 dark:text-white/90">Terms and Conditions,</span>
                                            and our <span class="text-gray-800 dark:text-white">Privacy Policy</span>
                                        </p>
                                    </label>
                                </div>
                            </div>

                            <button type="submit"
                                class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 flex w-full items-center justify-center rounded-lg px-4 py-3 text-sm font-medium text-white transition">
                                Sign Up
                            </button>
                        </div>
                    </form>

                    <div class="mt-5">
                        <p class="text-center text-sm font-normal text-gray-700 dark:text-gray-400 sm:text-start">
                            Already have an account?
                            <a href="/signin" class="text-brand-500 hover:text-brand-600">Sign In</a>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Right panel -->
            <div class="bg-brand-950 relative hidden h-full w-full items-center lg:grid lg:w-1/2">
                <div class="z-1 flex items-center justify-center">
                    <x-common.common-grid-shape />
                    <div class="flex max-w-xs flex-col items-center">
                        <a href="/" class="mb-4 block">
                            <img src="./images/logo/auth-logo.svg" alt="Logo" />
                        </a>
                        <p class="text-center text-gray-400">
                            Manage your team, roles and permissions
                        </p>
                    </div>
                </div>
            </div>

            <!-- Theme toggler -->
            <div class="fixed right-6 bottom-6 z-50">
                <button class="bg-brand-500 hover:bg-brand-600 inline-flex size-14 items-center justify-center rounded-full text-white transition-colors"
                    @click.prevent="$store.theme.toggle()">
                    <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17.4547 11.97L18.1799 12.1611C18.265 11.8383 18.1265 11.4982 17.8401 11.3266C17.5538 11.1551 17.1885 11.1934 16.944 11.4207L17.4547 11.97ZM8.0306 2.5459L8.57989 3.05657C8.80718 2.81209 8.84554 2.44682 8.67398 2.16046C8.50243 1.8741 8.16227 1.73559 7.83948 1.82066L8.0306 2.5459ZM12.9154 13.0035C9.64678 13.0035 6.99707 10.3538 6.99707 7.08524H5.49707C5.49707 11.1823 8.81835 14.5035 12.9154 14.5035V13.0035ZM16.944 11.4207C15.8869 12.4035 14.4721 13.0035 12.9154 13.0035V14.5035C14.8657 14.5035 16.6418 13.7499 17.9654 12.5193L16.944 11.4207ZM16.7295 11.7789C15.9437 14.7607 13.2277 16.9586 10.0003 16.9586V18.4586C13.9257 18.4586 17.2249 15.7853 18.1799 12.1611L16.7295 11.7789ZM10.0003 16.9586C6.15734 16.9586 3.04199 13.8433 3.04199 10.0003H1.54199C1.54199 14.6717 5.32892 18.4586 10.0003 18.4586V16.9586ZM3.04199 10.0003C3.04199 6.77289 5.23988 4.05695 8.22173 3.27114L7.83948 1.82066C4.21532 2.77574 1.54199 6.07486 1.54199 10.0003H3.04199ZM6.99707 7.08524C6.99707 5.52854 7.5971 4.11366 8.57989 3.05657L7.48132 2.03522C6.25073 3.35885 5.49707 5.13487 5.49707 7.08524H6.99707Z" fill="" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
@endsection