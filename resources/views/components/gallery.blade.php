@props(['images', 'title'])
@php $n = $images->count(); @endphp
@if ($n === 0)
    <div class="flex aspect-[16/9] items-center justify-center rounded-card bg-navy-50 text-navy-700/40"><x-ic name="building" class="h-16 w-16" /></div>
@else
<div x-data="gallery({{ $n }})" @keydown.window.arrow-right="box && next()" @keydown.window.arrow-left="box && prev()" @keydown.window.escape="box && close()">
    {{-- Slider: swipe on phones (native scroll-snap), arrows and thumbnails on larger screens, tap/click opens the full-screen viewer below. --}}
    <div x-data="{
            cur: 0, n: {{ $n }}, playing: false, timer: null,
            go(k) { this.cur = (k + this.n) % this.n; const t = this.$refs.track; t.scrollTo({ left: t.clientWidth * this.cur, behavior: 'smooth' }); },
            sync() { const t = this.$refs.track; this.cur = Math.round(t.scrollLeft / t.clientWidth); },
            start() { if (this.n < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; this.playing = true; clearInterval(this.timer); this.timer = setInterval(() => this.go(this.cur + 1), 5000); },
            stop() { this.playing = false; clearInterval(this.timer); },
            toggle() { this.playing ? this.stop() : this.start(); },
         }" x-init="start()" @pointerdown="stop()" @keydown="stop()" role="region" aria-roledescription="carousel" aria-label="{{ $title }} — {{ __('photos') }}">
        <div class="group relative overflow-hidden rounded-card bg-warm-100">
            <div x-ref="track" @scroll.debounce.80ms="sync()" tabindex="0" @keydown.arrow-right.prevent="go(cur + 1)" @keydown.arrow-left.prevent="go(cur - 1)"
                 class="flex snap-x snap-mandatory overflow-x-auto scroll-smooth [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($images as $k => $img)
                    <div class="aspect-[4/3] w-full shrink-0 snap-center md:aspect-[16/9]" role="group" aria-roledescription="slide" aria-label="{{ $k + 1 }} / {{ $n }}">
                        <button type="button" class="block h-full w-full cursor-zoom-in" @click="open({{ $k }})" aria-label="{{ $k === 0 ? $n.' '.__('photos').' — '.__('open photo gallery') : __('Open photo :n', ['n' => $k + 1]) }}">
                            <x-picture :media="$img" :alt="$title" sizes="(min-width:1024px) 1000px, 100vw" :eager="$k === 0" />
                        </button>
                    </div>
                @endforeach
            </div>
            @if ($n > 1)
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-navy-900/50 to-transparent"></div>
                <span class="absolute bottom-3 left-3 chip bg-navy-900/80 text-white" :aria-live="playing ? 'off' : 'polite'"><x-ic name="camera" class="h-3.5 w-3.5" /><span x-text="cur + 1"></span> / {{ $n }} {{ __('photos') }}</span>
                <button type="button" @click="toggle()" class="absolute bottom-3 right-3 flex h-9 w-9 items-center justify-center rounded-full bg-navy-900/70 text-white hover:bg-navy-900" :aria-label="playing ? '{{ __('Pause slideshow') }}' : '{{ __('Play slideshow') }}'">
                    <svg x-show="playing" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
                    <svg x-show="!playing" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                </button>
                <button type="button" @click="go(cur - 1)" class="absolute left-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/85 text-navy-900 shadow transition hover:bg-white md:flex" aria-label="{{ __('Previous photo') }}"><x-ic name="arrow" class="h-5 w-5 rotate-180" /></button>
                <button type="button" @click="go(cur + 1)" class="absolute right-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/85 text-navy-900 shadow transition hover:bg-white md:flex" aria-label="{{ __('Next photo') }}"><x-ic name="arrow" class="h-5 w-5" /></button>
            @endif
        </div>
        @if ($n > 1)
            <div class="mt-2 hidden gap-2 overflow-x-auto pb-1 md:flex [scrollbar-width:thin]">
                @foreach ($images as $k => $img)
                    <button type="button" @click="go({{ $k }})" class="h-16 w-24 shrink-0 overflow-hidden rounded-lg ring-2 ring-offset-2 transition" :class="cur === {{ $k }} ? 'ring-brand-600' : 'ring-transparent opacity-70 hover:opacity-100'" aria-label="{{ __('Show photo :n', ['n' => $k + 1]) }}"><img src="{{ $img->url(480) }}" alt="" loading="lazy" class="h-full w-full object-cover"></button>
                @endforeach
            </div>
        @endif
    </div>
    <div x-show="box" x-cloak x-transition.opacity class="fixed inset-0 z-[80] flex flex-col bg-navy-900/95" role="dialog" aria-modal="true" aria-label="{{ __('Photo gallery') }}" @touchstart="ts($event)" @touchend="te($event)">
        <div class="flex items-center justify-between p-4 text-white"><p class="text-sm" aria-live="polite"><span x-text="i + 1"></span> / {{ $n }}</p><button type="button" @click="close()" class="flex h-11 w-11 items-center justify-center rounded-full hover:bg-white/10" aria-label="{{ __('Close gallery') }}"><x-ic name="x" /></button></div>
        <div class="relative flex flex-1 items-center justify-center px-4 pb-4">
            <button type="button" @click="prev()" class="absolute left-3 z-10 flex h-12 w-12 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25" aria-label="{{ __('Previous photo') }}"><x-ic name="arrow" class="h-6 w-6 rotate-180" /></button>
            @foreach ($images as $k => $img)
                <img x-show="i === {{ $k }}" x-cloak x-transition.opacity.duration.200ms src="{{ $img->url(1600) }}" alt="{{ $img->altText($title) }}" class="max-h-[78vh] max-w-full rounded-lg object-contain" loading="lazy">
            @endforeach
            <button type="button" @click="next()" class="absolute right-3 z-10 flex h-12 w-12 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25" aria-label="{{ __('Next photo') }}"><x-ic name="arrow" class="h-6 w-6" /></button>
        </div>
    </div>
</div>
@endif
