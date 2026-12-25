<?php
use App\Models\{User,PublishedContent};
use App\Cms\Content\ContentService;
use App\Cms\Routing\UrlRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);
function cmsActor(string $role='super_admin'):User{return User::create(['name'=>'Test','email'=>uniqid().'@example.test','password'=>'FixtureOnly_123!','role'=>$role,'active'=>true]);}
function draft(string $title,string $slug,?string $path=null):array{return ['title'=>$title,'slug'=>$slug,'custom_path'=>$path,'layout'=>'boxed','body'=>'<p>Hello</p>','featured'=>false,'noindex'=>false];}
it('does not expose draft and preserves published snapshot on edit',function(){
 $actor=cmsActor();$svc=app(ContentService::class);$c=$svc->saveDraft($actor,'page',draft('Original','original'));
 expect(PublishedContent::count())->toBe(0);
 $svc->publish($actor,$c);
 $svc->saveDraft($actor,'page',draft('Changed','changed'),$c,$c->lock_version);
 expect(PublishedContent::first()->title)->toBe('Original');
 expect(app(UrlRegistry::class)->pathFor($c->id))->toBe('/original');
});
it('updates canonical and keeps old route after rename',function(){
 $actor=cmsActor();$svc=app(ContentService::class);$c=$svc->saveDraft($actor,'page',draft('Original','original'));$svc->publish($actor,$c);
 $c=$svc->saveDraft($actor,'page',draft('Changed','changed'),$c,$c->lock_version);$svc->publish($actor,$c);
 $this->get('/original')->assertRedirect('/changed')->assertStatus(301);
 $svc->unpublish($actor,$c);$this->get('/original')->assertNotFound();
});
it('rejects reserved paths and duplicate routes',function(){
 $actor=cmsActor();$svc=app(ContentService::class);
 expect(fn()=>$svc->saveDraft($actor,'page',draft('Admin','admin','/admin/a')))->toThrow(\Illuminate\Validation\ValidationException::class);
 $a=$svc->saveDraft($actor,'page',draft('One','same'));$svc->publish($actor,$a);
 $b=$svc->saveDraft($actor,'page',draft('Two','same'));
 expect(fn()=>$svc->publish($actor,$b))->toThrow(\Illuminate\Validation\ValidationException::class);
 expect(PublishedContent::count())->toBe(1);
});
it('blocks editor publishing',function(){
 $actor=cmsActor('editor');$svc=app(ContentService::class);$c=$svc->saveDraft($actor,'page',draft('Editor','editor'));
 expect(fn()=>$svc->publish($actor,$c))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});
it('rejects stale version',function(){
 $actor=cmsActor();$svc=app(ContentService::class);$c=$svc->saveDraft($actor,'page',draft('One','one'));$svc->saveDraft($actor,'page',draft('Two','two'),$c,$c->lock_version);
 expect(fn()=>$svc->saveDraft($actor,'page',draft('Three','three'),$c,1))->toThrow(\Illuminate\Validation\ValidationException::class);
});
