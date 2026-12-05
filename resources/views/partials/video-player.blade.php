@props(['model'])
{{-- Uploaded videos play in the page (nothing loads until played); YouTube/Vimeo videos open on their own site. --}}
@php $videos = $model->videoItems(); @endphp
@if ($videos)
    <section class="mt-10" aria-labelledby="video-title">
        <h2 id="video-title" class="font-display text-2xl font-semibold">{{ __('Videos') }}</h2>
        <div class="mt-3 space-y-5">
            @foreach ($videos as $v)
                <div>
                    @if ($v['title'])<p class="mb-2 text-sm font-semibold text-navy-900">{{ $v['title'] }}</p>@endif
                    @if ($v['file'])
                        <video class="w-full rounded-card bg-navy-900" controls playsinline preload="metadata" aria-label="{{ $v['title'] ?: __('Video') }}">
                            <source src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($v['file']) }}" type="{{ str_ends_with($v['file'], '.webm') ? 'video/webm' : 'video/mp4' }}">
                        </video>
                    @endif
                    @if ($v['url'] && preg_match('~^https://(www\.)?(youtube\.com|youtu\.be|vimeo\.com)/~', $v['url']))
                        <a class="mt-2 inline-flex items-center gap-2 font-semibold text-brand-700 hover:underline" href="{{ $v['url'] }}" target="_blank" rel="noopener noreferrer"><x-ic name="camera" class="h-5 w-5" />{{ __('Watch video') }}</a>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
