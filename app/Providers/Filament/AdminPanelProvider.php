<?php
namespace App\Providers\Filament;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Pages\Dashboard;
use Filament\Support\Colors\Color;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
class AdminPanelProvider extends PanelProvider {
    public function panel(Panel $panel): Panel {
        return $panel->default()->id('admin')->path('admin')->login()->profile()->multiFactorAuthentication([\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()->codeWindow(2)], isRequired: (bool)config('security.require_mfa'))->brandName(fn()=>app(\App\Cms\Appearance\SiteBranding::class)->resolve()['name'])->brandLogo(fn()=>new \Illuminate\Support\HtmlString(view('filament.brand')->render()))->brandLogoHeight('2.25rem')->darkModeBrandLogo(function(){ $branding=app(\App\Cms\Appearance\SiteBranding::class)->resolve(); return $branding['logo']?($branding['dark_logo']??$branding['logo']):null; })->favicon(fn()=>app(\App\Cms\Appearance\SiteBranding::class)->resolve()['favicon'])->colors(['primary' => Color::Teal])->viteTheme('resources/css/filament/admin/theme.css')->renderHook(\Filament\View\PanelsRenderHook::BODY_END, fn() => view('filament.media-paste'))->navigationGroups([
                \Filament\Navigation\NavigationGroup::make('Nội dung'),
                \Filament\Navigation\NavigationGroup::make('Thư viện'),
                \Filament\Navigation\NavigationGroup::make('Giao diện'),
                \Filament\Navigation\NavigationGroup::make('Marketing'),
                \Filament\Navigation\NavigationGroup::make('Hệ thống'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([Dashboard::class])->widgets([\App\Filament\Widgets\AdminQuickActions::class,\App\Filament\Widgets\CmsHealth::class,\App\Filament\Widgets\SecurityHealth::class])
            ->middleware([EncryptCookies::class,AddQueuedCookiesToResponse::class,StartSession::class,AuthenticateSession::class,ShareErrorsFromSession::class,VerifyCsrfToken::class,SubstituteBindings::class,DisableBladeIconComponents::class,DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class, \App\Http\Middleware\RejectInactiveUser::class], isPersistent: true);
    }
}
