<?php
use App\Models\{User,ContentType,FieldDefinition,PublishedContent,CmsForm,CmsLead,Media};
use App\Cms\Content\{ContentService,QueryEngine};
use App\Cms\Rendering\{BlockEngine,BindingResolver};
use App\Cms\Forms\FormEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);
function extActor():User{return User::create(['name'=>'Fixture','email'=>uniqid().'@example.test','password'=>'FixtureOnly_123!','role'=>'super_admin','active'=>true]);}
it('publishes custom type and indexes only public field values',function(){
 $a=extActor();ContentType::create(['key'=>'service','name'=>'Service','pattern'=>'/services/{slug}','enabled'=>true]);
 FieldDefinition::create(['content_type'=>'service','key'=>'power','label'=>'Power','field_type'=>'number','required'=>true,'is_public'=>true]);
 FieldDefinition::create(['content_type'=>'service','key'=>'secret_note','label'=>'Note','field_type'=>'text','is_public'=>false]);
 $svc=app(ContentService::class);$c=$svc->saveDraft($a,'service',['title'=>'Solar','slug'=>'solar','layout'=>'boxed','custom_fields'=>['power'=>550,'secret_note'=>'private']]);$svc->publish($a,$c);
 $published=PublishedContent::first();
 expect($published->snapshot['custom_fields'])->toHaveKey('power')->not->toHaveKey('secret_note');
 expect(app(QueryEngine::class)->query('service',null,'latest','vi',['power'=>'550'])->count())->toBe(1);
 expect(app(BindingResolver::class)->resolve('fields.secret_note',$published->snapshot))->toBe('');
});
it('rejects invalid block type and arbitrary binding',function(){
 expect(fn()=>app(BlockEngine::class)->validate([['type'=>'php','data'=>['code'=>'bad']]]))->toThrow(\Illuminate\Validation\ValidationException::class);
 expect(app(BindingResolver::class)->resolve('site.password',[]))->toBe('');
});
it('submits only consented validated fields and encrypts lead payload',function(){
 $form=CmsForm::create(['key'=>'contact','name'=>'Contact','fields'=>[['key'=>'email','label'=>'Email','type'=>'email','required'=>true]],'enabled'=>true,'consent_label'=>'Agree','retention_days'=>30]);
 expect(fn()=>app(FormEngine::class)->submit($form,['consent'=>false,'fields'=>['email'=>'person@example.test']]))->toThrow(\Illuminate\Validation\ValidationException::class);
 $lead=app(FormEngine::class)->submit($form,['consent'=>true,'fields'=>['email'=>'person@example.test','unexpected'=>'ignore']]);
 expect($lead->payload)->toBe(['email'=>'person@example.test']);
 expect($lead->getRawOriginal('payload'))->not->toContain('person@example.test');
});
it('private media is not resolved on public surface',function(){
 $m=Media::create(['uuid'=>(string)\Illuminate\Support\Str::uuid(),'name'=>'Private','disk'=>'local','path'=>'private-media/x.png','mime'=>'image/png','width'=>1,'height'=>1,'size'=>1,'sha256'=>str_repeat('0',64),'is_private'=>true]);
 expect(app(\App\Cms\Media\MediaUrl::class)->url($m->id))->toBeNull();
 $this->get('/media/'.$m->uuid.'/original')->assertNotFound();
});
it('creates separate canonical English path for translation',function(){
 $a=extActor();$svc=app(ContentService::class);
 $vi=$svc->saveDraft($a,'page',['title'=>'Giới thiệu','slug'=>'gioi-thieu','layout'=>'boxed','locale'=>'vi']);
 $en=$svc->saveDraft($a,'page',['title'=>'About','slug'=>'about','layout'=>'boxed','locale'=>'en','translation_group'=>$vi->translation_group]);
 $svc->publish($a,$vi);$svc->publish($a,$en);
 expect(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($en->id))->toBe('/en/about');
});
