<?php

use App\Cms\Appearance\MenuResolver;
use App\Cms\Demo\SolarDemoSeeder;
use App\Cms\Rendering\ComponentRegistry;
use App\Models\{CmsForm,Content,FieldDefinition,Menu,MenuAssignment,UrlRoute,User};
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->manifest = storage_path('app/demo/storefront-release.testing.json');
    @unlink($this->manifest);
    $this->admin = User::create(['name'=>'Admin','email'=>'admin@example.test','password'=>'FixtureOnly_123!','role'=>'super_admin','active'=>true]);
});

afterEach(function () {
    @unlink($this->manifest ?? storage_path('app/demo/storefront-release.testing.json'));
});

it('keeps the generic storefront neutral and uses external CSP compatible navigation code', function () {
    $this->get('/')->assertOk()
        ->assertSee('Universal CMS')
        ->assertDontSee('Solar Demo')
        ->assertDontSee('Giải pháp năng lượng sạch')
        ->assertDontSee('bao-gia-solar')
        ->assertDontSee('☀')
        ->assertDontSee('onclick=')
        ->assertSee('data-nav-toggle');

    expect(file_get_contents(resource_path('js/app.js')))->toContain("[data-nav-toggle]");
});

it('uses assigned primary and footer menus and resolves only working canonical destinations', function () {
    (new SolarDemoSeeder($this->manifest))->install(true, false);
    $resolver = app(MenuResolver::class);
    $primary = Menu::create(['key'=>'active-primary','name'=>'Assigned primary','locale'=>'vi','items'=>[]]);
    $footer = Menu::create(['key'=>'active-footer','name'=>'Assigned footer','locale'=>'vi','items'=>[]]);
    MenuAssignment::create(['location'=>'primary','locale'=>'vi','menu_id'=>$primary->id]);
    MenuAssignment::create(['location'=>'footer','locale'=>'vi','menu_id'=>$footer->id]);
    expect($resolver->activeMenu('primary')->id)->toBe($primary->id)
        ->and($resolver->activeMenu('footer')->id)->toBe($footer->id);

    $product = Content::where('slug','solar-tam-pin-jinko-550w')->firstOrFail();
    $canonical = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($product->id);
    UrlRoute::create(['path'=>'/old-solar-product','content_id'=>$product->id,'canonical'=>false]);
    expect($resolver->path(['path'=>'/old-solar-product']))->toBe($canonical)
        ->and($resolver->path(['content_id'=>$product->id]))->toBe($canonical)
        ->and($resolver->path(['path'=>'/san-pham']))->toBe('/san-pham')
        ->and($resolver->path(['path'=>'/forms/missing-form']))->toBeNull();

    CmsForm::where('key','bao-gia-solar')->update(['enabled'=>false]);
    expect($resolver->path(['path'=>'/forms/bao-gia-solar']))->toBeNull()
        ->and($resolver->diagnostic(['path'=>'/forms/bao-gia-solar']))->toBe('Form đang tắt.');
    $primary->update(['items'=>[['label'=>'Báo giá','path'=>'/forms/bao-gia-solar']]]);
    expect(app(ComponentRegistry::class)->render('menu',['name'=>'active-primary']))->not->toContain('href="/forms/bao-gia-solar"');
    $this->actingAs($this->admin);
    expect(app(ComponentRegistry::class)->render('menu',['name'=>'active-primary']))->toContain('Form đang tắt.');
    CmsForm::where('key','bao-gia-solar')->update(['enabled'=>true]);
    expect($resolver->path(['path'=>'/forms/bao-gia-solar']))->toBe('/forms/bao-gia-solar');
});

it('reports missing form components to admins while keeping public output empty', function () {
    expect(app(ComponentRegistry::class)->render('form',['name'=>'missing-form']))->toBe('');

    $this->actingAs($this->admin);
    expect(app(ComponentRegistry::class)->render('form',['name'=>'missing-form']))
        ->toContain('Form “missing-form” không tồn tại');
});

it('ignores empty catalog field filters and excludes non-filterable definitions from the form', function () {
    (new SolarDemoSeeder($this->manifest))->install(true, false);
    FieldDefinition::create(['content_type'=>'product','key'=>'solar_size','label'=>'Kích thước tấm pin','field_type'=>'text','is_public'=>true,'is_filterable'=>true]);
    FieldDefinition::create(['content_type'=>'product','key'=>'internal_margin','label'=>'Biên lợi nhuận nội bộ','field_type'=>'number','is_public'=>true,'is_filterable'=>false]);
    $this->get('/san-pham?fields[empty_field]=')->assertOk()
        ->assertSee('Kích thước tấm pin')
        ->assertDontSee('Biên lợi nhuận nội bộ');
});

it('keeps menu diagnostics private and makes their dropdown content readable', function () {
    $menu = Menu::create(['key'=>'primary','name'=>'Main','locale'=>'vi','items'=>[['label'=>'Missing','path'=>'/not-a-route']] ]);
    $this->get('/')->assertOk()->assertDontSee('Kiểm tra liên kết');
    $this->actingAs($this->admin)->get('/')->assertOk()
        ->assertSee('Kiểm tra liên kết')
        ->assertSee('aria-label="Các liên kết cần kiểm tra"', false)
        ->assertSee('<strong>Missing</strong>', false);
});

it('shows type-specific catalog controls and refuses cross-currency price ordering', function () {
    (new SolarDemoSeeder($this->manifest))->install(true, false);
    $this->get('/tin-tuc')->assertOk()->assertDontSee('value="price_asc"', false)->assertSee('Tất cả danh mục');
    $this->get('/tin-tuc?term=1')->assertOk()->assertSee('Đặt lại');
    $this->get('/search?q=not-present')->assertOk()->assertSee('Xóa tìm kiếm')->assertSee('Về trang chủ');

    $one = \App\Models\PublishedContent::where('type','product')->firstOrFail();
    $snapshot = $one->snapshot;
    $snapshot['currency'] = 'USD';
    $one->snapshot = $snapshot;
    $one->save();

    $this->get('/san-pham')->assertOk()->assertSee('nhiều loại tiền tệ')->assertDontSee('value="price_asc"', false);
    $this->get('/san-pham?order=price_asc')->assertRedirect();
    expect(fn()=>app(\App\Cms\Content\QueryEngine::class)->query('post',null,'price_asc'))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});
