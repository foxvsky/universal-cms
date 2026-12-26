<?php
namespace App\Providers\Filament;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Pages\Dashboard;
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
        return $panel->default()->id('admin')->path('admin')->login()->profile()->multiFactorAuthentication([\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()->codeWindow(2)], isRequired: (bool)config('security.require_mfa'))->brandName('Universal CMS')->navigationGroups([
                \Filament\Navigation\NavigationGroup::make('Nội dung')->icon('heroicon-o-document-text'),
                \Filament\Navigation\NavigationGroup::make('Thư viện')->icon('heroicon-o-photo'),
                \Filament\Navigation\NavigationGroup::make('Giao diện')->icon('heroicon-o-rectangle-group'),
                \Filament\Navigation\NavigationGroup::make('Marketing')->icon('heroicon-o-chart-bar'),
                \Filament\Navigation\NavigationGroup::make('Hệ thống')->icon('heroicon-o-cog-6-tooth'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->pages([Dashboard::class])->widgets([\App\Filament\Widgets\CmsHealth::class,\App\Filament\Widgets\SecurityHealth::class])
            ->middleware([EncryptCookies::class,AddQueuedCookiesToResponse::class,StartSession::class,AuthenticateSession::class,ShareErrorsFromSession::class,VerifyCsrfToken::class,SubstituteBindings::class,DisableBladeIconComponents::class,DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class, \App\Http\Middleware\RejectInactiveUser::class], isPersistent: true);
    }
}
