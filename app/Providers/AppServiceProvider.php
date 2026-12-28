<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
class AppServiceProvider extends ServiceProvider {
 public function register():void { $this->app->singleton(\App\Cms\Extension\ExtensionRegistry::class); $this->app->scoped(\App\Cms\Appearance\SiteBranding::class); $this->app->scoped(\App\Cms\Routing\UrlRegistry::class); }
 public function boot(): void {
    \Illuminate\Support\Facades\View::composer(['cms.*','theme::home','theme::detail','theme::catalog','theme::term','theme::search'],function($view):void{$view->with('siteBranding',app(\App\Cms\Appearance\SiteBranding::class)->resolve());});
    \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function($event){
        \App\Cms\Core\Audit::record('security.login','user',$event->user->getAuthIdentifier(),$event->user->getAuthIdentifier());
        try{
            \App\Models\LoginHistory::create(['user_id'=>$event->user->getAuthIdentifier(),'ip_address'=>request()->ip(),'user_agent'=>request()->userAgent()]);
        }catch(\Throwable){}
    });
    \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Failed::class, function($event){
        // Never record credentials, submitted email, or MFA codes.
        \App\Cms\Core\Audit::record('security.login_failed','auth','failed',null);
    });
    app(\App\Cms\Extension\ExtensionRegistry::class)->boot();
    foreach ([
        \App\Models\AuditEntry::class=>\App\Policies\ReadOnlyAuditPolicy::class,\App\Models\NotFoundEntry::class=>\App\Policies\ReadOnlyAuditPolicy::class,\App\Models\ContentType::class=>\App\Policies\RolePolicy::class,\App\Models\FieldDefinition::class=>\App\Policies\SettingsPolicy::class,\App\Models\CmsTemplate::class=>\App\Policies\AppearancePolicy::class,\App\Models\CmsRole::class=>\App\Policies\RolePolicy::class,\App\Models\CmsForm::class=>\App\Policies\LeadPolicy::class,\App\Models\CmsLead::class=>\App\Policies\LeadPolicy::class,\App\Models\Content::class=>\App\Policies\ContentPolicy::class,\App\Models\Term::class=>\App\Policies\ContentPolicy::class,\App\Models\Media::class=>\App\Policies\MediaPolicy::class,\App\Models\MediaPreset::class=>\App\Policies\MediaPolicy::class,\App\Models\Menu::class=>\App\Policies\AppearancePolicy::class,\App\Models\Widget::class=>\App\Policies\AppearancePolicy::class,\App\Models\Slider::class=>\App\Policies\AppearancePolicy::class,\App\Models\Setting::class=>\App\Policies\SettingsPolicy::class,\App\Models\User::class=>\App\Policies\UserPolicy::class
    ] as $model=>$policy) Gate::policy($model,$policy);
    foreach (['content','media','appearance','settings','seo'] as $prefix) {
        foreach (['read','write','publish'] as $action) {
            $ability=$prefix.'.'.$action;
            Gate::define($ability,fn(User $user)=>$user->allows($ability));
        }
    }
 }
}
