@extends('layouts.app')

@section('title', $title)

@section('content')
<div x-data="{
    modalOpen: false,
    activeTab: 'groq',
    saving: false,
    activeProvider: '{{ $config->active_provider }}',

    openModal(slug) {
        this.activeTab = slug || this.activeProvider || 'groq';
        this.modalOpen = true;
    },

    async saveProvider() {
        const slug    = this.activeTab;
        const keyEl   = document.getElementById('key-input-' + slug);
        const modelEl = document.getElementById('model-select-' + slug);
        const toggleEl= document.getElementById('toggle-btn-' + slug);
        const apiKey  = keyEl?.value?.trim() || null;
        const model   = modelEl?.value || null;
        const enabled = toggleEl ? toggleEl.dataset.enabled === '1' : true;
        this.saving = true;
        try {
            const res = await fetch('/ai-config/providers/' + slug + '/update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ api_key: apiKey || undefined, model, enabled }),
            });
            const data = await res.json();
            if (data.success) {
                if (model) { const l = document.getElementById('model-label-' + slug); if(l) l.textContent = model; }
                if (apiKey) {
                    const s = document.getElementById('key-status-' + slug);
                    if(s){ s.textContent='● Saved'; s.className='text-xs font-medium text-green-500 dark:text-green-400'; }
                    if(keyEl) keyEl.value = '';
                }
                updateBadge(slug, enabled);
                showToast('Saved successfully', 'success');
                this.modalOpen = false;
            } else {
                showToast(data.message || 'Save failed', 'error');
            }
        } catch(e) { showToast('Network error', 'error'); }
        finally    { this.saving = false; }
    },

    async activateProvider(slug) {
        const btn = document.getElementById('activate-btn-' + slug);
        if(btn) btn.disabled = true;
        try {
            const res = await fetch('/ai-config/providers/' + slug + '/activate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (data.success) {
                showToast(data.active + ' is now active', 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(data.message || 'Could not activate', 'error');
                if(btn) btn.disabled = false;
            }
        } catch(e) {
            showToast('Network error', 'error');
            if(btn) btn.disabled = false;
        }
    }
}">

    {{-- ── Header ──────────────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
        <div>
            <h1 class="text-lg font-semibold text-gray-900 dark:text-white tracking-tight">AI Configuration</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">One provider active at a time. Configure API keys and models below.</p>
        </div>
        <button
            @click="openModal(null)"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border transition-colors
                   border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:text-gray-900
                   dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:text-white dark:hover:bg-gray-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M15 7a2 2 0 0 1 2 2m4 0a6 6 0 0 1-7.743 5.743L11 17H9v2H7v2H4a1 1 0 0 1-1-1v-2.586a1 1 0 0 1 .293-.707l5.964-5.964A6 6 0 1 1 21 9z"/>
            </svg>
            Change API Keys
        </button>
    </div>

    {{-- Flash --}}
    @if(session('success'))
    <div class="mb-5 px-4 py-3 rounded-lg bg-green-500/10 border border-green-500/20 text-green-600 dark:text-green-400 text-sm">
        {{ session('success') }}
    </div>
    @endif

    {{-- ── Provider Cards ──────────────────────────────────────────────────── --}}
    <p class="text-xs font-semibold tracking-widest uppercase text-gray-400 dark:text-gray-500 mb-3">Available Providers</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3 mb-7">
        @foreach($providers as $p)
        @php
            $isActive   = $p['active'];
            $isDisabled = !$p['has_key'];
            $isFallback = $config->fallback_provider === $p['slug'];
        @endphp
        <div id="card-{{ $p['slug'] }}"
             class="relative flex flex-col rounded-xl border p-4 transition-all duration-200 overflow-hidden group
                    bg-white dark:bg-gray-800/50
                    {{ $isActive ? 'shadow-lg' : 'border-gray-200 dark:border-gray-700/60 hover:border-gray-300 dark:hover:border-gray-600/80' }}"
             style="{{ $isActive ? 'border-color:'.$p['color'].';box-shadow:0 0 0 1px '.$p['color'].'33,0 4px 24px rgba(0,0,0,.12)' : '' }}">

            {{-- Top accent bar --}}
            <div class="absolute top-0 inset-x-0 h-0.5 transition-opacity duration-200 {{ $isActive ? 'opacity-100' : 'opacity-0 group-hover:opacity-20' }}"
                 style="background:{{ $p['color'] }}"></div>

            {{-- Logo + Status --}}
            <div class="flex items-start justify-between mb-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-sm flex-shrink-0 select-none"
                     style="background:{{ $p['color'] }}18;color:{{ $p['color'] }}">
                    @switch($p['slug'])
                        @case('groq')       GQ  @break
                        @case('openrouter') OR  @break
                        @case('openai')     AI  @break
                        @case('claude')     Cl  @break
                        @case('gemini')     G   @break
                    @endswitch
                </div>
                <div class="flex flex-col items-end gap-1 mt-0.5">
                    @if($isActive)
                    <span class="inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-full bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 dark:bg-green-400 animate-pulse"></span>Active
                    </span>
                    @endif
                    <span id="badge-{{ $p['slug'] }}"
                          class="text-xs font-medium px-2 py-0.5 rounded-full
                                 {{ $p['enabled'] ? 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20' : 'bg-gray-100 dark:bg-gray-700/50 text-gray-500 dark:text-gray-500 border border-gray-200 dark:border-gray-700/50' }}">
                        {{ $p['enabled'] ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>
            </div>

            {{-- Name --}}
            <p class="text-sm font-semibold text-gray-900 dark:text-white leading-tight">{{ $p['label'] }}</p>
            <p class="text-xs text-gray-400 dark:text-gray-500 mb-1">{{ $p['company'] }}</p>

            {{-- Speed badge for Groq --}}
            @if($p['slug'] === 'groq')
            <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-orange-500/10 text-orange-600 dark:text-orange-400 border border-orange-500/20 mb-2 w-fit">
                ⚡ Fastest
            </span>
            @elseif($p['slug'] === 'openrouter')
            <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20 mb-2 w-fit">
                🔀 Multi-model
            </span>
            @else
            <div class="mb-2"></div>
            @endif

            {{-- Current model --}}
            <div class="flex items-center gap-1.5 px-2 py-1.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700/40 mb-3 min-w-0">
                <svg class="w-3 h-3 text-gray-400 dark:text-gray-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>
                </svg>
                <span id="model-label-{{ $p['slug'] }}" class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $p['model'] }}</span>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-2 mt-auto">
                @if($isActive)
                <div class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-green-500/10 text-green-600 dark:text-green-400 border border-green-500/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-green-500 dark:bg-green-400"></span> Live
                </div>
                @else
                <button
                    id="activate-btn-{{ $p['slug'] }}"
                    @click="activateProvider('{{ $p['slug'] }}')"
                    {{ !$p['has_key'] ? 'disabled' : '' }}
                    title="{{ !$p['has_key'] ? 'Set an API key first' : 'Set as active provider' }}"
                    class="flex-1 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all active:scale-95
                           {{ !$p['has_key'] ? 'bg-gray-100 dark:bg-gray-700/30 text-gray-400 dark:text-gray-600 cursor-not-allowed' : 'text-white hover:opacity-90' }}"
                    style="{{ $p['has_key'] ? 'background:'.$p['color'] : '' }}">
                    Set Active
                </button>
                @endif

                <button
                    @click="openModal('{{ $p['slug'] }}')"
                    title="Configure API key"
                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg transition-colors flex-shrink-0
                           bg-gray-100 hover:bg-gray-200 border border-gray-200 text-gray-500 hover:text-gray-700
                           dark:bg-gray-700/40 dark:hover:bg-gray-700 dark:border-gray-700/40 dark:text-gray-500 dark:hover:text-gray-200">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M15 7a2 2 0 0 1 2 2m4 0a6 6 0 0 1-7.743 5.743L11 17H9v2H7v2H4a1 1 0 0 1-1-1v-2.586a1 1 0 0 1 .293-.707l5.964-5.964A6 6 0 1 1 21 9z"/>
                    </svg>
                </button>
            </div>

            {{-- Set as Fallback button --}}
            @if(!$isActive)
            <button
                type="button"
                onclick="setFallback('{{ $isFallback ? 'null' : $p['slug'] }}')"
                class="w-full mt-2 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all active:scale-95
                       {{ $isFallback ? 'text-white' : 'bg-gray-100 dark:bg-gray-700/30 text-gray-500 hover:text-gray-700 hover:bg-gray-200 dark:hover:text-gray-300 dark:hover:bg-gray-700/50' }}"
                style="{{ $isFallback ? 'background:'.$p['color'] : '' }}">
                @if($isFallback)
                    <span class="inline-flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-white inline-block"></span>
                        Fallback
                    </span>
                @else
                    Set as Fallback
                @endif
            </button>
            @endif

        </div>
        @endforeach
    </div>

    {{-- ── Model Settings ──────────────────────────────────────────────────── --}}
    <p class="text-xs font-semibold tracking-widest uppercase text-gray-400 dark:text-gray-500 mb-3">Model Settings</p>

    <div class="rounded-xl border border-gray-200 dark:border-gray-700/60 bg-white dark:bg-gray-800/50 p-5">
        <form method="POST" action="{{ route('ai-config.update') }}">
            @csrf @method('PATCH')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                {{-- Temperature --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Temperature
                        <span class="text-gray-400 dark:text-gray-600 font-normal ml-1 text-xs">0 = focused · 2 = creative</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="range" name="temperature" min="0" max="2" step="0.05"
                               value="{{ $config->temperature }}"
                               class="flex-1 accent-indigo-500 cursor-pointer h-1.5"
                               oninput="document.getElementById('temp-display').textContent=(+this.value).toFixed(2)">
                        <span id="temp-display"
                              class="min-w-[3.2rem] text-center text-xs font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-500/10 border border-indigo-500/20 rounded-lg px-2 py-1">
                            {{ number_format($config->temperature, 2) }}
                        </span>
                    </div>
                </div>

                {{-- Max Tokens --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Max Tokens</label>
                    <input type="number" name="max_tokens"
                           value="{{ $config->max_tokens }}"
                           min="100" max="32000" step="100"
                           class="w-full px-3 py-2 rounded-lg text-sm transition-colors
                                  bg-gray-50 border border-gray-200 text-gray-900 placeholder-gray-400
                                  focus:outline-none focus:border-indigo-400 focus:ring-1 focus:ring-indigo-400/30
                                  dark:bg-gray-900/60 dark:border-gray-700 dark:text-white dark:placeholder-gray-600
                                  dark:focus:border-indigo-500 dark:focus:ring-indigo-500/30">
                </div>
            </div>

            {{-- System Prompt --}}
            <div class="mb-5">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    System Prompt
                    <span class="text-gray-400 dark:text-gray-600 font-normal ml-1 text-xs">optional</span>
                </label>
                <textarea name="system_prompt" rows="3"
                          placeholder="You are a helpful assistant…"
                          class="w-full px-3 py-2 rounded-lg text-sm transition-colors resize-none
                                 bg-gray-50 border border-gray-200 text-gray-900 placeholder-gray-400
                                 focus:outline-none focus:border-indigo-400 focus:ring-1 focus:ring-indigo-400/30
                                 dark:bg-gray-900/60 dark:border-gray-700 dark:text-white dark:placeholder-gray-600
                                 dark:focus:border-indigo-500 dark:focus:ring-indigo-500/30">{{ $config->system_prompt }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-500 transition-colors active:scale-95">
                    Save Settings
                </button>
            </div>
        </form>
    </div>

    {{-- ═══════════════════ MODAL ══════════════════════════════════════════ --}}
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
         style="display:none">

        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm"
             @click="modalOpen = false"
             x-show="modalOpen"
             x-transition:enter="transition duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
        </div>

        {{-- Panel --}}
        <div class="relative w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl z-10 overflow-hidden
                    bg-white border border-gray-200 dark:bg-gray-800 dark:border-gray-700"
             x-show="modalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95">

            {{-- Modal header --}}
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700/80">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center">
                        <svg class="w-4 h-4 text-indigo-500 dark:text-indigo-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M15 7a2 2 0 0 1 2 2m4 0a6 6 0 0 1-7.743 5.743L11 17H9v2H7v2H4a1 1 0 0 1-1-1v-2.586a1 1 0 0 1 .293-.707l5.964-5.964A6 6 0 1 1 21 9z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">Configure Provider</h3>
                </div>
                <button @click="modalOpen = false"
                        class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors
                               bg-gray-100 hover:bg-gray-200 text-gray-500 hover:text-gray-700
                               dark:bg-gray-700/50 dark:hover:bg-gray-700 dark:text-gray-400 dark:hover:text-white">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Provider tabs --}}
            <div class="flex gap-1.5 px-5 py-3 border-b border-gray-100 dark:border-gray-700/50 overflow-x-auto">
                @foreach($providers as $p)
                <button
                    @click="activeTab = '{{ $p['slug'] }}'"
                    :style="activeTab === '{{ $p['slug'] }}' ? 'background:{{ $p['color'] }}18;border-color:{{ $p['color'] }}50;color:{{ $p['color'] }}' : ''"
                    :class="activeTab === '{{ $p['slug'] }}' ? '' : 'border-gray-200 text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:border-gray-700 dark:text-gray-500 dark:hover:text-gray-300 dark:hover:border-gray-600'"
                    class="flex-shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold border transition-all">
                    {{ $p['label'] }}
                </button>
                @endforeach
            </div>

            {{-- Tab panels --}}
            <div class="px-5 py-4 space-y-4">
                @foreach($providers as $p)
                <div x-show="activeTab === '{{ $p['slug'] }}'" x-cloak style="display:none">

                    {{-- Info box for Groq --}}
                    @if($p['slug'] === 'groq')
                    <div class="rounded-lg bg-orange-500/5 border border-orange-500/20 px-3 py-2.5 text-xs text-orange-600 dark:text-orange-300">
                        ⚡ <strong>Groq</strong> offers the fastest inference available. Free tier included. Get your key at <a href="https://console.groq.com" target="_blank" class="underline">console.groq.com</a>
                    </div>
                    @elseif($p['slug'] === 'openrouter')
                    <div class="rounded-lg bg-purple-500/5 border border-purple-500/20 px-3 py-2.5 text-xs text-purple-600 dark:text-purple-300">
                        🔀 <strong>OpenRouter</strong> gives access to 100+ models with one API key. Free models available. Get your key at <a href="https://openrouter.ai" target="_blank" class="underline">openrouter.ai</a>
                    </div>
                    @endif

                    {{-- API Key input --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">API Key</label>
                            <span id="key-status-{{ $p['slug'] }}"
                                  class="text-xs font-medium {{ $p['has_key'] ? 'text-green-600 dark:text-green-400' : 'text-red-500 dark:text-red-400' }}">
                                {{ $p['has_key'] ? '● Saved' : '● Not set' }}
                            </span>
                        </div>
                        <div class="relative">
                            <input type="password"
                                   id="key-input-{{ $p['slug'] }}"
                                   placeholder="{{ $p['has_key'] ? 'Leave blank to keep existing key' : 'Paste API key here…' }}"
                                   autocomplete="off"
                                   class="w-full px-3 py-2 pr-10 rounded-lg text-sm font-mono transition-colors
                                          bg-gray-50 border border-gray-200 text-gray-900 placeholder-gray-400
                                          focus:outline-none focus:border-indigo-400 focus:ring-1 focus:ring-indigo-400/30
                                          dark:bg-gray-900/70 dark:border-gray-700 dark:text-white dark:placeholder-gray-600
                                          dark:focus:border-indigo-500 dark:focus:ring-indigo-500/30">
                            <button type="button"
                                    onclick="document.getElementById('key-input-{{ $p['slug'] }}').type = document.getElementById('key-input-{{ $p['slug'] }}').type === 'password' ? 'text' : 'password'"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:text-gray-600 dark:hover:text-gray-400 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        <a href="{{ $p['docs_url'] }}" target="_blank" rel="noopener"
                           class="inline-block mt-1.5 text-xs text-gray-400 hover:text-indigo-500 dark:text-gray-600 dark:hover:text-indigo-400 transition-colors">
                            Get key from {{ $p['company'] }} →
                        </a>
                    </div>

                    {{-- Model select --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Model</label>
                        <select id="model-select-{{ $p['slug'] }}"
                                class="w-full px-3 py-2 rounded-lg text-sm transition-colors
                                       bg-gray-50 border border-gray-200 text-gray-900
                                       focus:outline-none focus:border-indigo-400 focus:ring-1 focus:ring-indigo-400/30
                                       dark:bg-gray-900/70 dark:border-gray-700 dark:text-white
                                       dark:focus:border-indigo-500 dark:focus:ring-indigo-500/30">
                            @foreach($p['models'] as $m)
                            <option value="{{ $m }}" {{ $p['model'] === $m ? 'selected' : '' }}>{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Enable toggle --}}
                    <div class="flex items-center justify-between px-4 py-3 rounded-xl border
                                bg-gray-50 border-gray-200 dark:bg-gray-900/40 dark:border-gray-700/50">
                        <div>
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Enable Provider</p>
                            <p class="text-xs text-gray-400 dark:text-gray-600 mt-0.5">Must be enabled to set as active</p>
                        </div>
                        <button type="button"
                                id="toggle-btn-{{ $p['slug'] }}"
                                data-enabled="{{ $p['enabled'] ? '1' : '0' }}"
                                onclick="toggleEnabled('{{ $p['slug'] }}')"
                                class="relative w-10 h-5 rounded-full transition-colors duration-200 flex-shrink-0 {{ $p['enabled'] ? 'bg-indigo-500' : 'bg-gray-300 dark:bg-gray-700' }}">
                            <div id="toggle-thumb-{{ $p['slug'] }}"
                                 class="absolute top-0.5 w-4 h-4 rounded-full bg-white shadow-sm transition-transform duration-200 {{ $p['enabled'] ? 'translate-x-5' : 'translate-x-0.5' }}">
                            </div>
                        </button>
                    </div>

                </div>
                @endforeach
            </div>

            {{-- Modal footer --}}
            <div class="flex items-center justify-end gap-2.5 px-5 py-4 border-t border-gray-100 dark:border-gray-700/80">
                <button @click="modalOpen = false"
                        class="px-4 py-2 rounded-lg text-sm font-medium transition-colors
                               text-gray-600 hover:text-gray-800 bg-gray-100 hover:bg-gray-200 border border-gray-200
                               dark:text-gray-400 dark:hover:text-white dark:bg-gray-700/40 dark:hover:bg-gray-700 dark:border-gray-700/50">
                    Cancel
                </button>
                <button @click="saveProvider()"
                        :disabled="saving"
                        class="inline-flex items-center gap-2 px-5 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed transition-colors active:scale-95">
                    <span x-text="saving ? 'Saving…' : 'Save'">Save</span>
                    <svg x-show="saving" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                </button>
            </div>

        </div>
    </div>

    {{-- ── Toast ────────────────────────────────────────────────────────── --}}
    <div id="ai-toast"
         class="fixed bottom-6 right-6 z-[9999] hidden items-center gap-2 px-4 py-3 rounded-xl text-sm font-semibold shadow-2xl border transition-all">
    </div>

</div>
@endsection

@push('scripts')
<script>
function toggleEnabled(slug) {
    const btn   = document.getElementById('toggle-btn-' + slug);
    const thumb = document.getElementById('toggle-thumb-' + slug);
    if (!btn) return;
    const nowOn = btn.dataset.enabled !== '1';
    btn.dataset.enabled = nowOn ? '1' : '0';
    const isDark = document.documentElement.classList.contains('dark');
    btn.className = `relative w-10 h-5 rounded-full transition-colors duration-200 flex-shrink-0 ${nowOn ? 'bg-indigo-500' : (isDark ? 'bg-gray-700' : 'bg-gray-300')}`;
    thumb.className = `absolute top-0.5 w-4 h-4 rounded-full bg-white shadow-sm transition-transform duration-200 ${nowOn ? 'translate-x-5' : 'translate-x-0.5'}`;

    const activateBtn = document.getElementById('activate-btn-' + slug);
    if (activateBtn) {
        const providers = @json($providers);
        const p = providers.find(x => x.slug === slug);
        activateBtn.disabled = !nowOn;
        if (nowOn && p) {
            activateBtn.style.background = p.color;
            activateBtn.className = activateBtn.className
                .replace(/bg-gray-100\s+dark:bg-gray-700\/30\s+text-gray-400\s+dark:text-gray-600\s+cursor-not-allowed/, 'text-white hover:opacity-90');
        } else {
            activateBtn.style.background = '';
            activateBtn.className = activateBtn.className
                .replace('text-white hover:opacity-90', 'bg-gray-100 dark:bg-gray-700/30 text-gray-400 dark:text-gray-600 cursor-not-allowed');
        }
    }
}

function updateBadge(slug, enabled) {
    const badge = document.getElementById('badge-' + slug);
    if (!badge) return;
    badge.textContent = enabled ? 'Enabled' : 'Disabled';
    badge.className = `text-xs font-medium px-2 py-0.5 rounded-full ${
        enabled
        ? 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20'
        : 'bg-gray-100 dark:bg-gray-700/50 text-gray-500 border border-gray-200 dark:border-gray-700/50'
    }`;
}

let toastTimer;
function showToast(msg, type) {
    const el = document.getElementById('ai-toast');
    el.textContent = msg;
    const isDark = document.documentElement.classList.contains('dark');
    const base = 'fixed bottom-6 right-6 z-[9999] flex items-center gap-2 px-4 py-3 rounded-xl text-sm font-semibold shadow-2xl border transition-all';
    el.className = type === 'success'
        ? base + (isDark ? ' bg-gray-900 text-white border-gray-700' : ' bg-white text-gray-900 border-gray-200')
        : base + ' bg-red-500/10 text-red-500 border-red-500/20';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        el.className = el.className.replace('flex', 'hidden');
    }, 3000);
}

async function setFallback(slug) {
    try {
        const res = await fetch('/ai-config/fallback', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ provider: slug === 'null' ? null : slug }),
        });
        const data = await res.json();
        if (data.success) {
            showToast(slug && slug !== 'null' ? slug + ' set as fallback' : 'Fallback removed', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.message || 'Failed to set fallback', 'error');
        }
    } catch(e) {
        showToast('Network error', 'error');
    }
}
</script>
@endpush
