@php $fs = app(\App\Services\SettingsService::class); @endphp
<footer class="mt-10 bg-navy-900 pb-24 text-warm-100 lg:pb-0">
    <div class="container-x py-8 text-sm">
        <p class="font-semibold text-white">{{ __('Marketed by') }} {{ $fs->get('general.site_name') }}</p>
        <p class="mt-1 max-w-3xl text-warm-300">{{ __('An independent real-estate marketing platform. This page is not the developer’s official website; agreements are between you and the developer.') }}</p>
        <ul class="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-xs text-warm-300">
            <li><a class="hover:text-white" href="{{ route('legal', 'privacy-policy') }}">{{ __('Privacy Policy') }}</a></li>
            <li><a class="hover:text-white" href="{{ route('legal', 'terms-and-conditions') }}">{{ __('Terms & Conditions') }}</a></li>
            <li><a class="hover:text-white" href="{{ route('legal', 'disclaimer') }}">{{ __('Disclaimer') }}</a></li>
            <li><a class="hover:text-white" href="{{ route('legal', 'cookie-policy') }}">{{ __('Cookie Policy') }}</a></li>
            @if (\App\Support\Tracking::enabled())<li><button type="button" x-data class="hover:text-white" @click="$dispatch('open-consent')">{{ __('Cookie settings') }}</button></li>@endif
        </ul>
        <p class="mt-4 text-xs text-warm-300">© {{ date('Y') }} {{ $fs->get('general.site_name') }}</p>
    </div>
</footer>
