@if ($project->is_share_project)
{{-- One quiet line, not a boxed warning: buyers of land shares should still be told to check the papers (docs/27). --}}
<p class="mt-8 text-xs leading-relaxed text-warm-500"><span class="font-semibold text-warm-700">{{ __('Before you pay anything') }}:</span> {{ __('Check the land deed, approvals and the agreement before paying. Nothing on this page is a promise of returns.') }}</p>
@endif
