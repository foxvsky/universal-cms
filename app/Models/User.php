<?php
namespace App\Models;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class User extends Authenticatable implements FilamentUser, \Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication, \Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery {
    use HasFactory, Notifiable;
    use \Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
    use \Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
    protected $fillable=['name','email','password','role','active','cms_role_id'];
    protected $hidden=['password','remember_token','app_authentication_secret','app_authentication_recovery_codes'];
    protected function casts(): array {return ['password'=>'hashed','active'=>'boolean','email_verified_at'=>'datetime','app_authentication_secret'=>'encrypted','app_authentication_recovery_codes'=>'encrypted:array'];}
    public function canAccessPanel(Panel $panel): bool {return $this->active && (in_array($this->role,['super_admin','admin','editor','seo'],true)||($this->cms_role_id && CmsRole::find($this->cms_role_id)));}
    public function allows(string $ability): bool {
        if (!$this->active) return false;
        if ($this->role === 'super_admin') return true;
        if($this->cms_role_id) return in_array($ability,CmsRole::find($this->cms_role_id)?->permissions??[],true);
        return in_array($ability, match($this->role){
            'admin'=>['content.read','content.write','content.publish','media.read','media.write','appearance.read','appearance.write','settings.read','lead.read','lead.write','seo.read','seo.write'],
            'editor'=>['content.read','content.write','media.read','media.write'],
            'seo'=>['content.read','seo.read'],
            default=>[],
        },true);
    }
}
