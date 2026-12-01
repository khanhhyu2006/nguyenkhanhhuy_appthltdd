@props(['branding'])
<span class="logo site-brand-mark" aria-hidden="true" style="--brand-accent: {{ $branding->accent }}; --brand-text: {{ $branding->markTextColor() }}">
    <span>{{ mb_strtoupper(mb_substr($branding->name, 0, 1)) }}</span>
    @if ($branding->logo_path)
        <img src="{{ asset($branding->logo_path) }}" alt="" width="40" height="40" data-service-logo>
    @endif
</span>
<span class="site-brand-name">{{ $branding->name }}</span>
