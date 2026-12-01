@props(['name', 'logo' => null])
@php($source = \App\Support\ServiceLogo::source($logo))
<span class="service-logo" aria-hidden="true">
    <span>{{ mb_strtoupper(mb_substr(trim($name), 0, 1)) }}</span>
    @if ($source)
        <img src="{{ $source }}" alt="" width="26" height="26" loading="lazy" referrerpolicy="no-referrer" data-service-logo>
    @endif
</span>
