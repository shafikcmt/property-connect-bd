@php
    $s = app(\App\Services\SettingsService::class);
    $gallery = $project->media->where('collection', 'gallery')->where('is_private', false)->values();
    $range = $project->publicPriceRange();
    $wa = \App\Support\Phone::whatsapp($s->get('contact.whatsapp')); $phone = $s->get('contact.phone');
    $waText = rawurlencode("Hello, I'd like to know more about {$project->tr('name')}");
    $desc = \Illuminate\Support\Str::limit(strip_tags((string) ($project->tr('summary') ?: $project->tr('description'))), 155);
    $statusColor = ['upcoming' => 'bg-gold-500 text-navy-900', 'ongoing' => 'bg-info text-white', 'ready' => 'bg-brand-600 text-white', 'completed' => 'bg-warm-700 text-white'][$project->status->value];
    $facts = array_filter([['Status', $project->status->label()], ['Handover', $project->handover_on?->translatedFormat('M Y')], ['Total floors', $project->total_floors], ['Total units', $project->total_units]], fn ($f) => filled($f[1]));
@endphp
{{-- Ad landing page: same facts as the project page, one clear action, no site navigation. Not indexed; canonical points at the project page. --}}
<x-layouts.app :title="$project->seo_title ?: $project->tr('name')" :description="$project->seo_description ?: $desc" robots="noindex,follow" :canonical="route('projects.show', $project->slug)"
               :image="$gallery->first()?->url(1600)" :brand="$project->isBranded() ? $project->developer : null" minimal>
    @include('partials.track-event', ['event' => 'ViewContent', 'params' => ['content_name' => $project->name, 'content_type' => 'project']])
    {{-- On phones: photos, then the form, then the details. On wide screens: photos and details on the left, the form beside them from the top. --}}
    <div class="container-x mt-4 grid gap-6 pb-28 lg:grid-cols-[1fr_390px] lg:gap-x-8 lg:pb-10">
        <div id="gallery" class="min-w-0 lg:col-start-1 lg:row-start-1">
            <x-gallery :images="$gallery" :title="$project->tr('name')" />
            @if ($gallery->isNotEmpty() && in_array($project->status->value, ['upcoming', 'ongoing'], true))<p class="mt-2 text-xs text-warm-500">{{ __('Images are artist’s impressions of the planned building and may differ from the final result.') }}</p>@endif
        </div>
        <aside class="lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:sticky lg:top-20 lg:self-start">
            <x-quick-form :project="$project" />
        </aside>
        <div class="min-w-0 lg:col-start-1 lg:row-start-2">
            <div class="flex flex-wrap items-center gap-2"><span class="chip {{ $statusColor }}">{{ $project->status->label() }}</span></div>
            <h1 class="mt-3 font-display text-3xl font-semibold leading-tight sm:text-4xl">{{ $project->tr('name') }}</h1>
            <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-warm-700">
                @if ($project->location)<span class="flex items-center gap-2"><x-ic name="pin" class="h-5 w-5 text-brand-600" />{{ $project->location->fullName() }}</span>@endif
                <span>{{ __('by') }} <span class="font-semibold text-navy-900">{{ $project->developer->name }}</span></span>
            </p>
            @if ($range)<div class="mt-4"><p class="text-xs text-warm-500">{{ __('Price range') }}</p><p class="font-display text-3xl font-semibold text-navy-900">{{ \App\Support\Money::short($range['from']) }}@if ($range['to']) – {{ \App\Support\Money::short($range['to']) }}@endif</p></div>@endif
            @if ($facts)<dl class="mt-6 grid grid-cols-2 gap-px overflow-hidden rounded-card border border-warm-100 bg-warm-100 sm:grid-cols-4">
                @foreach ($facts as [$k, $v])<div class="bg-white p-4"><dt class="text-xs uppercase tracking-wide text-warm-500">{{ __($k) }}</dt><dd class="mt-1 font-semibold text-navy-900">{{ $v }}</dd></div>@endforeach
            </dl>@endif
            @if ($project->tr('description'))<section class="mt-8"><h2 class="font-display text-2xl font-semibold">{{ __('About the project') }}</h2><p class="prose-pc mt-3 whitespace-pre-line">{{ \Illuminate\Support\Str::limit(strip_tags((string) $project->tr('description')), 700) }}</p></section>@endif
            @include('projects.partials.shares')
            @if ($project->unitTypes->isNotEmpty())<section class="mt-8"><h2 class="font-display text-2xl font-semibold">{{ __('Unit types') }}</h2>
                <div class="mt-4 overflow-x-auto rounded-card border border-warm-100" tabindex="0" role="region" aria-label="{{ __('Unit types table') }}"><table class="w-full min-w-[420px] text-left text-sm"><tbody class="divide-y divide-warm-100">
                    @foreach ($project->unitTypes as $u)<tr><th scope="row" class="p-3 font-semibold text-navy-900">{{ $u->name }}</th><td class="p-3">{{ $u->size_sqft_min ? number_format((float) $u->size_sqft_min).($u->size_sqft_max ? '–'.number_format((float) $u->size_sqft_max) : '').' '.__('sqft') : '—' }}</td><td class="p-3">{{ $project->price_verified && $u->price_from ? \App\Support\Money::short($u->price_from).($u->price_to ? ' – '.\App\Support\Money::short($u->price_to) : '') : __('On request') }}</td></tr>@endforeach
                </tbody></table></div></section>@endif
            @if ($project->amenities->isNotEmpty())<section class="mt-8"><h2 class="font-display text-2xl font-semibold">{{ __('Amenities') }}</h2><ul class="mt-3 flex flex-wrap gap-2">@foreach ($project->amenities->take(10) as $a)<li class="chip border border-warm-100 bg-white text-warm-900">{{ $a->name }}</li>@endforeach</ul></section>@endif
            @include('projects.partials.installments')
            @include('projects.partials.risk-note')
            <p class="mt-6"><a class="inline-flex items-center gap-2 font-semibold text-brand-700 hover:underline" href="{{ route('projects.show', $project->slug) }}">{{ __('Full project page') }} <x-ic name="arrow" class="h-4 w-4" /></a></p>
        </div>
    </div>
    <div class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-3 gap-2 border-t border-warm-100 bg-white/95 p-3 backdrop-blur lg:hidden">
        @if ($phone)<a href="tel:{{ preg_replace('/[^+\d]/', '', $phone) }}" class="inline-flex min-h-11 items-center justify-center gap-1 rounded-input border border-navy-900 text-sm font-semibold"><x-ic name="phone" class="h-4 w-4" />{{ __('Call') }}</a>@else<span></span>@endif
        @if ($wa)<a href="https://wa.me/{{ $wa }}?text={{ $waText }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center justify-center gap-1 rounded-input bg-[#25D366] text-sm font-semibold text-white"><x-ic name="whatsapp" class="h-4 w-4" />{{ __('WhatsApp') }}</a>@else<span></span>@endif
        <a href="#inquiry" class="inline-flex min-h-11 items-center justify-center rounded-input bg-brand-600 text-sm font-semibold text-white">{{ __('Enquire') }}</a>
    </div>
</x-layouts.app>
