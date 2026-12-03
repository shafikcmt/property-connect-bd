{{-- Slim header for ad landing pages: one job, to get a call or an enquiry. No site navigation. --}}
@php $hs = app(\App\Services\SettingsService::class); $hPhone = $hs->get('contact.phone'); $hWa = \App\Support\Phone::whatsapp($hs->get('contact.whatsapp')); @endphp
<header class="sticky top-0 z-50 border-b border-warm-100 bg-white/95 backdrop-blur-md">
    <div class="container-x flex h-14 items-center justify-between gap-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2 whitespace-nowrap" aria-label="{{ $hs->get('general.site_name') }}">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-navy-900 text-gold-500"><x-ic name="building" class="h-4 w-4" /></span>
            <span class="font-display text-base font-semibold text-navy-900" lang="en">Ghor<span class="text-brand-600">bari</span></span>
        </a>
        <div class="flex items-center gap-2">
            <x-lang-switch />
            @if ($hPhone)<a href="tel:{{ preg_replace('/[^+\d]/', '', $hPhone) }}" class="inline-flex min-h-10 items-center gap-2 rounded-input border border-navy-900 px-3 text-sm font-semibold text-navy-900"><x-ic name="phone" class="h-4 w-4" /><span class="hidden sm:inline">{{ $hPhone }}</span><span class="sm:hidden">{{ __('Call') }}</span></a>@endif
            @if ($hWa)<a href="https://wa.me/{{ $hWa }}" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center gap-2 rounded-input bg-[#25D366] px-3 text-sm font-semibold text-white"><x-ic name="whatsapp" class="h-4 w-4" /><span class="hidden sm:inline">{{ __('WhatsApp') }}</span></a>@endif
        </div>
    </div>
</header>
