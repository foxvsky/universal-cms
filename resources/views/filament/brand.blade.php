@php($branding = app(\App\Cms\Appearance\SiteBranding::class)->resolve())
@if($branding['logo'])
<picture class="ucms-admin-brand">
    <img src="{{ $branding['logo'] }}" alt="{{ $branding['alt'] }}" style="display:block;max-width:min(100%,14rem);max-height:2.25rem;width:auto;height:auto;object-fit:contain">
</picture>
@else
<span>{{ $branding['name'] }}</span>
@endif
