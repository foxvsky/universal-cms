<?php
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);
it('denies inactive and editor sensitive operations',function(){
 $u=new User(['role'=>'editor','active'=>true]);
 expect($u->allows('content.write'))->toBeTrue()->and($u->allows('settings.write'))->toBeFalse()->and($u->allows('content.publish'))->toBeFalse();
 $u->active=false;expect($u->allows('content.write'))->toBeFalse();
});
it('denies seo content mutation',function(){
 $seo=new User(['role'=>'seo','active'=>true]);
 expect($seo->allows('content.read'))->toBeTrue()->and($seo->allows('content.write'))->toBeFalse()->and($seo->allows('content.publish'))->toBeFalse()->and($seo->allows('settings.write'))->toBeFalse();
});
it('denies crafted admin http access for editor and inactive users',function(){
 $editor=User::create(['name'=>'Editor','email'=>'editor@example.test','password'=>'FixtureOnly_123!','role'=>'editor','active'=>true]);
 $this->actingAs($editor)->get('/admin/settings')->assertForbidden();
 $this->actingAs($editor)->get('/admin/users')->assertForbidden();
 $inactive=User::create(['name'=>'Inactive','email'=>'inactive@example.test','password'=>'FixtureOnly_123!','role'=>'editor','active'=>false]);
 $this->actingAs($inactive)->get('/admin')->assertForbidden();
});
it('audit log stores no secret payload',function(){
 \App\Cms\Core\Audit::record('user.updated','user',1,1);
 $row=\Illuminate\Support\Facades\DB::table('cms_audit')->first();
 expect(array_keys((array)$row))->toContain('action','subject','subject_id','actor_id')->and(json_encode($row))->not->toContain('password','secret');
});
