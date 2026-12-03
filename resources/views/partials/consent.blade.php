{{-- Cookie banner. Shown only when an analytics/advertising ID is configured; both choices carry equal weight. Trackers load only after "Accept" (see resources/js/consent.js). --}}
<div x-data='consent(@json(["pixel" => $pixel, "ga4" => $ga4]))' @open-consent.window="show = true" x-cloak>
    <div x-show="show" x-transition.opacity role="dialog" aria-modal="false" aria-labelledby="consent-title"
         class="fixed inset-x-3 bottom-[4.75rem] z-[70] rounded-card border border-warm-100 bg-white p-4 text-sm text-warm-900 shadow-2xl sm:left-auto sm:right-4 sm:max-w-md lg:bottom-4">
        <p id="consent-title" class="font-semibold text-navy-900">{{ __('Cookies') }}</p>
        <p class="mt-1 text-warm-700">{{ __('We use cookies to see how the site is used and to measure our advertising. Essential cookies are always on; the others load only if you accept.') }}
            <a class="underline" href="{{ route('legal', 'cookie-policy') }}">{{ __('Cookie Policy') }}</a></p>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <button type="button" @click="decline()" class="inline-flex min-h-11 items-center justify-center rounded-input border border-warm-300 px-4 font-semibold text-navy-900 hover:bg-warm-50">{{ __('Decline') }}</button>
            <button type="button" @click="accept()" class="inline-flex min-h-11 items-center justify-center rounded-input border border-brand-600 bg-brand-600 px-4 font-semibold text-white hover:bg-brand-700">{{ __('Accept') }}</button>
        </div>
    </div>
</div>
