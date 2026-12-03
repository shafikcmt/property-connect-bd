{{-- Marks a moment for the (consent-gated) analytics script. Carries no personal data. --}}
<span hidden data-track-event="{{ $event }}" data-track-params="{{ json_encode($params ?? [], JSON_UNESCAPED_UNICODE) }}"></span>
