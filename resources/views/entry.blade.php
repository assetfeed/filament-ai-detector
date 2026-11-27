@php
    use Filament\Support\Facades\FilamentAsset;

    $payload = [
        'key' => $getKey(),
        'value' => $getState() === null ? '' : (is_scalar($getState()) ? (string) $getState() : ''),
        'plain' => $isPlainText(),
        'state' => $getRecord() ? $aiState() : ['status' => 'none', 'windows' => []],
        'labels' => __('filament-ai-detector::ai-detector.ui'),
    ];
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    {{-- The component draws into the DOM itself: Livewire leaves it alone. --}}
    <div
        wire:ignore
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('ai-detection', 'assetfeed/filament-ai-detector') }}"
        x-data="aiDetection(@js($payload))"
        class="fi-aid"
    >
        <div x-ref="body" class="fi-aid-body">
            <div x-ref="text" class="fi-aid-text"></div>
            <div x-ref="layer" class="aid-marks" aria-hidden="true"></div>
        </div>

        <div class="fi-aid-bar">
            <button
                type="button"
                class="fi-aid-mbadge"
                x-bind:class="`fi-aid-mbadge--${level}`"
                x-bind:disabled="!canJump"
                x-bind:title="fresh ? t('badge_hint') : ''"
                x-on:click="next()"
            >
                <span class="fi-aid-mbadge__dot" x-bind:class="{ 'is-spinning': checking }"></span>
                <span class="fi-aid-mbadge__label" x-text="badgeText"></span>
                <span x-show="fresh" x-cloak class="fi-aid-mbadge__meter"><i x-bind:style="{ width: `${Math.max(pct, 2)}%` }"></i></span>
                <template x-if="canJump">
                    <span class="fi-aid-mbadge__next"><span class="fi-aid-mbadge__divider"></span><span x-text="t('to_rewrite', { count: flaggedCount })"></span></span>
                </template>
            </button>

            <div x-show="fresh" x-cloak x-ref="views" class="fi-aid-mviews" role="radiogroup" x-bind:aria-label="t('marks_view')" x-on:keydown="onKey($event)">
                <template x-for="v in views" x-bind:key="v">
                    <button
                        type="button"
                        role="radio"
                        class="fi-aid-mviews__btn"
                        x-bind:data-view="v"
                        x-bind:aria-checked="view === v ? 'true' : 'false'"
                        x-bind:aria-label="t(v === 'highlight' ? 'highlight' : v === 'bars' ? 'bars' : 'off')"
                        x-bind:title="t(v === 'highlight' ? 'highlight' : v === 'bars' ? 'bars' : 'off')"
                        x-bind:tabindex="view === v ? 0 : -1"
                        x-on:click="setView(v)"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <g x-show="v === 'highlight'"><path d="m9 11-6 6v3h9l3-3"/><path d="m22 12-4.6 4.6a2 2 0 0 1-2.8 0l-5.2-5.2a2 2 0 0 1 0-2.8L14 4"/></g>
                            <g x-show="v === 'bars'"><path d="M17 5H3"/><path d="M21 12H8"/><path d="M21 19H8"/><path d="M3 12v7"/></g>
                            <g x-show="v === 'off'"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></g>
                        </svg>
                    </button>
                </template>
            </div>

            <span class="fi-aid-mspacer"></span>
            <span x-show="error" x-cloak class="fi-aid-error" x-text="error"></span>
            <span x-show="!error && checkedAt" x-cloak class="fi-aid-mwhen" x-text="t('checked', { when: checkedAt })"></span>
            <button type="button" class="fi-aid-mrecheck" x-bind:disabled="checking" x-on:click="recheck()" x-text="checking ? t('checking') : t('recheck')"></button>
        </div>

        {{-- The hover card of a marked passage: a picture of what the marks already say, so hidden from assistive tech. --}}
        <template x-teleport="body">
            <div
                x-show="card"
                x-cloak
                class="fi-aid-mcard"
                x-bind:class="card ? [`fi-aid-mcard--${card.kind}`, card.above ? 'is-above' : ''] : ''"
                x-bind:style="card ? { left: `${card.left}px`, top: `${card.top}px` } : ''"
                aria-hidden="true"
            >
                <template x-if="card">
                    <div>
                        <div class="fi-aid-mcard__head">
                            <span class="fi-aid-mcard__icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <g x-show="card.kind === 'ai'"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/></g>
                                    <g x-show="card.kind === 'human'"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></g>
                                    <g x-show="card.kind === 'unsure'"><circle cx="12" cy="12" r="10"/><path d="M9 9.5a3 2.5 0 016 0c0 2-2 2-3 3.5"/><path d="M12 17h.01"/></g>
                                </svg>
                            </span>
                            <span class="fi-aid-mcard__label" x-text="card.label"></span>
                            <span class="fi-aid-mcard__words" x-text="card.words"></span>
                        </div>
                        <div x-show="card.fill !== null" class="fi-aid-mcard__meter"><i x-bind:style="{ width: `${Math.max(card.fill ?? 0, 2)}%` }"></i></div>
                        <p x-show="card.share" class="fi-aid-mcard__share"><span class="fi-aid-mcard__dot"></span><span x-text="card.share"></span></p>
                    </div>
                </template>
            </div>
        </template>
    </div>
</x-dynamic-component>
