@props(['project'])
{{-- One short form for project pages: name, phone, and whether they want a site visit or just details. Visit-only fields (Friday, slot, visitors, note) appear when "visit" is chosen. --}}
<span id="visit" class="sr-only"></span>
<section id="inquiry" class="rounded-card border border-warm-100 bg-white p-6 shadow-sm" aria-labelledby="quick-title"
    x-data="{ intent: '{{ old('intent', 'visit') }}', busy: false }"
    x-init="if (location.hash === '#visit') intent = 'visit'"
    @hashchange.window="if (location.hash === '#visit') intent = 'visit'; else if (location.hash === '#inquiry') intent = 'info'">
    <h2 id="quick-title" class="font-display text-xl font-semibold">{{ __('Interested in this project?') }}</h2>
    <p class="mt-1 text-sm text-warm-700">{{ __('Leave your number and we will call you.') }}</p>
    @if (session('form') === 'quick')
        <div class="mt-4 rounded-input border border-brand-600 bg-brand-600/5 p-4 text-sm text-navy-900" role="status"><x-ic name="check" class="mr-1 inline h-5 w-5 text-brand-600" />{{ __(session('status')) }}</div>
        @include('partials.track-event', ['event' => 'Lead', 'params' => ['content_name' => $project->name, 'content_category' => session('intent', 'info')]])
    @else
        @php $user = auth()->user(); @endphp
        <form method="POST" action="{{ route('quick.store') }}" class="mt-4 space-y-4" @submit="busy = true">
            @csrf
            <input type="hidden" name="project_id" value="{{ $project->id }}">
            <input type="hidden" name="_t" value="{{ now()->timestamp }}">
            <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
            <fieldset>
                <legend class="sr-only">{{ __('What would you like?') }}</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-center gap-2 rounded-input border px-3 py-3 text-sm font-medium transition" :class="intent === 'visit' ? 'border-brand-600 bg-brand-600/5 text-navy-900' : 'border-warm-100 text-warm-700'"><input type="radio" name="intent" value="visit" x-model="intent" class="accent-[#0e8f6e]"> {{ __('I want to visit the site') }}</label>
                    <label class="flex cursor-pointer items-center gap-2 rounded-input border px-3 py-3 text-sm font-medium transition" :class="intent === 'info' ? 'border-brand-600 bg-brand-600/5 text-navy-900' : 'border-warm-100 text-warm-700'"><input type="radio" name="intent" value="info" x-model="intent" class="accent-[#0e8f6e]"> {{ __('I want to know more') }}</label>
                </div>
                @error('intent')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </fieldset>
            <div><label class="label" for="q-name">{{ __('Full name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input class="input" id="q-name" name="name" value="{{ old('name', $user?->name) }}" required maxlength="100" autocomplete="name" @error('name') aria-invalid="true" @enderror>
                @error('name')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="q-phone">{{ __('Phone / WhatsApp') }} <span class="text-danger" aria-hidden="true">*</span></label>
                <input class="input" id="q-phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone', $user?->phone) }}" required placeholder="01XXXXXXXXX" autocomplete="tel" @error('phone') aria-invalid="true" @enderror>
                @error('phone')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            {{-- Only for "I want to visit": an upcoming Friday, one of two time slots (never the Jummah Prayer Break) and the party size. --}}
            <div x-show="intent === 'visit'" x-cloak class="space-y-4" :aria-hidden="intent !== 'visit'">
                @php $fridays = \App\Support\VisitSchedule::fridays(); @endphp
                <div><label class="label" for="q-date">{{ __('Preferred site visit date') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <select class="input" id="q-date" name="preferred_date" :required="intent === 'visit'" :disabled="intent !== 'visit'" @error('preferred_date') aria-invalid="true" @enderror>
                        <option value="">{{ __('Choose a Friday') }}</option>
                        @foreach ($fridays as $d)<option value="{{ $d }}" @selected(old('preferred_date') === $d)>{{ \Carbon\Carbon::parse($d)->locale(app()->getLocale())->translatedFormat('l, d F Y') }}</option>@endforeach
                    </select>
                    <p class="mt-1 text-xs text-warm-700">{{ __('Site visits are on Fridays only.') }}</p>
                    @error('preferred_date')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="q-slot">{{ __('Preferred visit time') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <select class="input" id="q-slot" name="preferred_window" aria-describedby="q-break" :required="intent === 'visit'" :disabled="intent !== 'visit'" @error('preferred_window') aria-invalid="true" @enderror>
                        <option value="">{{ __('Choose a time') }}</option>
                        @foreach (\App\Support\VisitSchedule::SLOTS as $k => $l)<option value="{{ $k }}" @selected(old('preferred_window') === $k)>{{ __($l) }}</option>@endforeach
                    </select>
                    <p class="mt-2 rounded-input bg-warm-50 px-3 py-2 text-xs text-warm-700" id="q-break"><span class="font-semibold text-navy-900">{{ __('Jummah Prayer Break') }}</span>: 12:40 PM – 2:00 PM — {{ __('no appointments. Booking resumes from 2:00 PM.') }}</p>
                    @error('preferred_window')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="q-visitors">{{ __('Number of visitors') }} <span class="text-danger" aria-hidden="true">*</span></label>
                    <select class="input" id="q-visitors" name="visitor_count" :required="intent === 'visit'" :disabled="intent !== 'visit'" @error('visitor_count') aria-invalid="true" @enderror>
                        <option value="">{{ __('Choose') }}</option>
                        @foreach (\App\Support\VisitSchedule::VISITORS as $k => $l)<option value="{{ $k }}" @selected((string) old('visitor_count') === (string) $k)>{{ __($l) }}</option>@endforeach
                    </select>
                    @error('visitor_count')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="q-message">{{ __('Additional message') }} <span class="text-xs font-normal text-warm-700">({{ __('optional') }})</span></label>
                    <textarea class="input" id="q-message" name="message" rows="3" maxlength="1000" :disabled="intent !== 'visit'">{{ old('message') }}</textarea>
                    @error('message')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            </div>
            <div>
                <label class="flex items-start gap-2.5 text-sm text-warm-700"><input type="checkbox" name="consent" value="1" class="mt-1 h-4 w-4 accent-[#0e8f6e]" @checked(old('consent')) required>
                    <span>{{ __('I agree to be contacted about this request and accept the') }} <a href="{{ route('legal', 'privacy-policy') }}" class="underline" target="_blank">{{ __('Privacy Policy') }}</a>.</span></label>
                @error('consent')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <x-ui.button type="submit" class="w-full" ::disabled="busy"><span x-show="!busy">{{ __('Send request') }}</span><span x-show="busy" x-cloak>{{ __('Sending…') }}</span></x-ui.button>
        </form>
    @endif
</section>
