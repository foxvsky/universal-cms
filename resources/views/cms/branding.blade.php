@php($branding = app(\App\Cms\Appearance\SiteBranding::class)->resolve())
@if($branding['logo'])
  <picture class="site-branding-image">
    @if($branding['dark_logo'])<source media="(prefers-color-scheme: dark)" srcset="{{ $branding['dark_logo'] }}">@endif
    <img src="{{ $branding['logo'] }}" alt="{{ $branding['alt'] }}" width="240" height="72" decoding="async">
  </picture>
@else
  <span class="site-branding-text">{{ $branding['name'] }}</span>
@endif
