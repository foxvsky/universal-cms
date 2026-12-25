<?php

use App\Cms\Core\Security\{ImageUploadSecurity,UrlSafety};
use App\Cms\Media\MediaManager;
use App\Cms\Content\{ContentService,QueryEngine};
use App\Cms\Rendering\{HtmlSanitizer,BlockEngine};
use App\Models\{User,Media,FieldDefinition};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Storage,DB,Gate};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function securityActor(string $role='editor'):User {
    return User::create(['name'=>'Security fixture','email'=>uniqid().'@example.test','password'=>'FixtureOnly_123!','role'=>$role,'active'=>true]);
}
function securityPng():string {
    $img=imagecreatetruecolor(12,12);
    ob_start();imagepng($img);$bytes=ob_get_clean();imagedestroy($img);
    return $bytes;
}

it('normalizes image bytes and removes appended data before private delivery',function(){
    Storage::fake('local');$actor=securityActor();
    $file='staged/'.$actor->id.'/fixture.png';
    Storage::disk('local')->put($file,securityPng().'TAIL_MARKER');
    $m=app(MediaManager::class)->ingest($actor,$file,'Safe',null,true);
    expect(Storage::disk('local')->get($m->path))->not->toContain('TAIL_MARKER');
    expect($m->sha256)->toBe(hash('sha256',Storage::disk('local')->get($m->path)));
    Storage::disk('local')->assertMissing($file);
    $url='/media/'.$m->uuid.'/original';
    $this->get($url)->assertNotFound();
    $other=securityActor();
    $this->actingAs($other)->get($url)->assertNotFound();
    $this->actingAs($actor)->get($url)->assertOk()->assertHeader('X-Content-Type-Options','nosniff');
});

it('rejects other actor paths double extensions disguised files and extension mismatch',function(){
    Storage::fake('local');$actor=securityActor();$other=securityActor();
    $svc=app(MediaManager::class);
    foreach(['staged/'.$other->id.'/valid.png','staged/'.$actor->id.'/../escape.png','staged/'.$actor->id.'/double.php.png'] as $path)
        expect(fn()=>$svc->ingest($actor,$path,'Bad',null))->toThrow(ValidationException::class);
    foreach(['fake.png'=>'not an image','mismatch.jpg'=>securityPng()] as $name=>$bytes){
        $path='staged/'.$actor->id.'/'.$name;Storage::disk('local')->put($path,$bytes);
        expect(fn()=>$svc->ingest($actor,$path,'Bad',null))->toThrow(ValidationException::class);
        Storage::disk('local')->assertMissing($path);
    }
    expect(Media::count())->toBe(0);
});

it('rejects files exceeding decoder bounds and temp uploads from users without media permission',function(){
    config(['security.uploads.max_pixels'=>100]);
    expect(fn()=>app(ImageUploadSecurity::class)->decode(securityPng(),'png'))->toThrow(ValidationException::class);
    $request=\Illuminate\Http\Request::create('/upload','POST');
    $request->setUserResolver(fn()=>securityActor('seo'));
    expect(fn()=>app(\App\Http\Middleware\AuthorizeTemporaryUpload::class)->handle($request,fn()=>response('ok')))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});

it('rejects untrusted hosts and sends baseline headers',function(){
    $this->get('http://untrusted.example.test/robots.txt')->assertStatus(400);
    $this->get('http://universal-cms.local/robots.txt')->assertOk()->assertHeader('X-Content-Type-Options','nosniff')->assertHeader('X-Frame-Options','DENY');
});

it('cleans stored HTML and escapes bound text; rejects unsafe destinations',function(){
    $html=app(HtmlSanitizer::class)->clean('<p onmouseover="bad()">Hello<script>bad()</script><a href="javascript:bad()">link</a></p>');
    expect($html)->not->toContain('<script','onmouseover=','javascript:');
    $block=app(BlockEngine::class)->render([['type'=>'heading','data'=>['text'=>'<img src=x onerror=bad()>']]]);
    expect($block)->toContain('&lt;img')->not->toContain('<img');
    foreach(['//evil.test','/../bad','/a%2fb','javascript:bad()'] as $path)expect(UrlSafety::localPath($path))->toBeNull();
    expect(UrlSafety::localPath('/san-pham/one'))->toBe('/san-pham/one');
});

it('uses bound search and field values and rejects unsafe sort or private filter',function(){
    $actor=securityActor('super_admin');$svc=app(ContentService::class);
    FieldDefinition::create(['content_type'=>'product','key'=>'size','label'=>'Size','field_type'=>'text','is_public'=>true]);
    FieldDefinition::create(['content_type'=>'product','key'=>'secret','label'=>'Secret','field_type'=>'text','is_public'=>false]);
    $c=$svc->saveDraft($actor,'product',['title'=>'Normal','slug'=>'normal','layout'=>'boxed','custom_fields'=>['size'=>'small','secret'=>'hidden']]);
    $svc->publish($actor,$c);
    $engine=app(QueryEngine::class);
    expect($engine->query('product',null,'latest','vi',['size'=>"' OR 1=1 --"])->count())->toBe(0);
    expect(fn()=>$engine->query('product',null,'invalid sort'))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    expect(fn()=>$engine->query('product',null,'latest','vi',['secret'=>'hidden']))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});

it('encrypts and hides MFA fields and prevents changing super admin record',function(){
    $admin=securityActor('super_admin');$other=securityActor('super_admin');
    $admin->forceFill(['app_authentication_secret'=>'fixture-secret','app_authentication_recovery_codes'=>['fixture-code']])->save();
    expect($admin->getRawOriginal('app_authentication_secret'))->not->toContain('fixture-secret');
    expect($admin->toArray())->not->toHaveKey('app_authentication_secret');
    expect(Gate::forUser($admin)->allows('update',$other))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete',$other))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete',$admin))->toBeFalse();
});
