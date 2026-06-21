@props(['compact' => false])

<a href="{{ url('/') }}" {{ $attributes->merge(['class' => 'inline-flex shrink-0']) }}>
    @if ($compact)
        {{-- Collapsed sidebar: just the glyph --}}
        <span class="inquire-logo-mark flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-500/10">
            <svg viewBox="0 0 12 26" fill="none" stroke="currentColor" stroke-linecap="round" width="12" height="23" aria-hidden="true">
                <circle cx="6" cy="7" r="4.5" stroke-width="1.55"/>
                <line x1="6" y1="11.4" x2="6" y2="25" stroke-width="1.85"/>
            </svg>
        </span>
    @else
        <div class="flex flex-col items-center gap-[5px] select-none">
            {{-- Wordmark: "Inqu" + magnifying-glass i glyph + "re" --}}
            <span class="inquire-logo-mark" aria-label="Inquire"
                  style="font-family:'Instrument Serif',Georgia,serif;font-size:33px;line-height:.92;letter-spacing:.004em;font-weight:400;white-space:nowrap;display:inline-flex;align-items:baseline;">
                Inqu<!--
                --><svg viewBox="0 0 12 26" fill="none" stroke="currentColor" stroke-linecap="round"
                        style="height:23px;width:12px;vertical-align:baseline;margin:0 1px 0 .5px;display:inline-block;"
                        aria-hidden="true">
                    <circle cx="6" cy="7" r="4.5" stroke-width="1.55"/>
                    <line x1="6" y1="11.4" x2="6" y2="25" stroke-width="1.85"/>
                </svg><!--
                -->re
            </span>
            {{-- Tagline --}}
            <span class="inquire-logo-tagline"
                  style="font-size:8px;font-weight:700;letter-spacing:.36em;text-transform:uppercase;padding-left:.36em;">
                Document Intelligence
            </span>
        </div>
    @endif
</a>
