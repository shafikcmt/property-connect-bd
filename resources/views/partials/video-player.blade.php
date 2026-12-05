@props(['model'])
{{-- Uploaded videos play in the page. YouTube/Vimeo videos sit behind a play button: nothing is requested from them until the visitor presses play (privacy and speed). --}}
@php $videos = $model->videoItems(); @endphp
@if ($videos)
    <section id="videos" class="mt-10" aria-labelledby="video-title">
        <h2 id="video-title" class="font-display text-2xl font-semibold">{{ __('Videos') }}</h2>
        <div class="mt-4 grid gap-6 {{ count($videos) > 1 ? 'sm:grid-cols-2' : '' }}">
            @foreach ($videos as $v)
                @php $embed = \App\Support\VideoEmbed::from($v['url']); $title = $v['title'] ?: __('Video'); @endphp
                <figure class="overflow-hidden rounded-card border border-warm-100 bg-white shadow-sm">
                    @if ($v['file'])
                        <video class="aspect-video w-full bg-navy-900" controls playsinline preload="metadata" aria-label="{{ $title }}">
                            <source src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($v['file']) }}" type="{{ str_ends_with($v['file'], '.webm') ? 'video/webm' : 'video/mp4' }}">
                        </video>
                    @elseif ($embed)
                        <div class="relative aspect-video w-full bg-navy-900" x-data="{ on: false }">
                            <button type="button" x-show="!on" @click="on = true" class="group absolute inset-0 flex flex-col items-center justify-center gap-3 bg-gradient-to-br from-navy-900 to-navy-700 px-6 text-center text-white" aria-label="{{ __('Play video') }}: {{ $title }}">
                                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-white/95 text-brand-600 shadow-lg transition group-hover:scale-105"><svg class="ml-1 h-7 w-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span>
                                <span class="line-clamp-2 text-sm font-semibold">{{ $title }}</span>
                                <span class="text-xs text-white/70">{{ __('Plays from :provider when you press play.', ['provider' => $embed['provider']]) }}</span>
                            </button>
                            <template x-if="on"><iframe class="absolute inset-0 h-full w-full" src="{{ $embed['src'] }}" title="{{ $title }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe></template>
                        </div>
                    @endif
                    @if ($v['title'] || ($v['url'] && $embed))
                        <figcaption class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm">
                            <span class="font-semibold text-navy-900">{{ $v['title'] }}</span>
                            @if ($v['url'] && $embed)<a class="inline-flex items-center gap-1 text-brand-700 hover:underline" href="{{ $v['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('Open on :provider', ['provider' => $embed['provider']]) }}</a>@endif
                        </figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
    </section>
@endif
