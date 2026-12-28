<?php

use App\Cms\Demo\SolarDemoSeeder;
use App\Models\{CmsForm, Content, Media, MediaPreset, MediaVariant, Menu, PublishedContent, Setting, Slider, Term, UrlRoute, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->solarManifest = storage_path('app/demo/solar-demo-manifest.testing.json');
    @unlink($this->solarManifest);
    User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
});

afterEach(function () {
    @unlink($this->solarManifest ?? storage_path('app/demo/solar-demo-manifest.testing.json'));
});

it('installs and cleans up solar demo fixture safely (AC01)', function () {
    $originalMenu = Menu::create(['key'=>'primary','name'=>'Original navigation','locale'=>'vi','items'=>[['label'=>'Products','path'=>'/catalog/product']]]);
    $originalSlider = Slider::create(['key'=>'homepage-slider','name'=>'Original slider','active'=>true,'autoplay'=>false,'delay'=>5000,'loop'=>false,'items'=>[],'display_config'=>[]]);
    Setting::create(['key'=>'site.name','value'=>'Example Site']);
    $svc = new SolarDemoSeeder($this->solarManifest);
    $result = $svc->install(true, true, false);

    expect($result['mode'])->toBe('applied');
    expect(Term::where('slug', 'like', 'solar-%')->count())->toBe(8);
    expect(Media::where('name', 'like', 'Solar Demo -%')->count())->toBe(8);
    expect(MediaPreset::whereIn('key', ['solar-demo-card','solar-demo-thumb'])->count())->toBe(2);
    expect(PublishedContent::where('type','post')->where('title','like','[Solar Demo]%')->count())->toBe(2);
    expect(PublishedContent::where('type','product')->where('title','like','[Solar Demo]%')->count())->toBe(4);
    expect(Content::where('type','post')->where('slug','like','solar-%')->where('workflow','draft')->count())->toBe(1);
    expect(Content::where('type','product')->where('slug','like','solar-%')->where('workflow','draft')->count())->toBe(1);
    expect(Content::where('slug', 'like', 'solar-%')->count())->toBe(12);
    expect(MediaVariant::where('preset','solar-demo-thumb')->count())->toBe(8);
    expect(CmsForm::where('key', 'bao-gia-solar')->exists())->toBeTrue();
    expect(Slider::where('key', 'homepage-slider')->where('active', true)->exists())->toBeTrue();
    $menu = Menu::where('key', 'primary')->first();
    expect(collect($menu->items)->pluck('label')->all())->toContain('Sản phẩm', 'Liên hệ báo giá');
    expect(collect($menu->items)->firstWhere('label', 'Sản phẩm')['path'])->toBe('/san-pham')
        ->and(collect($menu->items)->firstWhere('label', 'Tin tức')['path'])->toBe('/tin-tuc')
        ->and(Slider::where('key', 'homepage-slider')->first()->items[0]['link'])->toBe('/san-pham');

    // Drafts exist but are not public.
    $draft = Content::where('slug', 'solar-goi-giai-phap-nha-xuong-draft')->firstOrFail();
    expect(\App\Models\PublishedContent::where('content_id', $draft->id)->exists())->toBeFalse();

    $cleanup = $svc->cleanup(true);
    expect($cleanup['mode'])->toBe('applied');
    expect(Term::where('slug', 'like', 'solar-%')->count())->toBe(0);
    expect(Content::where('slug', 'like', 'solar-%')->count())->toBe(0);
    expect(UrlRoute::where('path','like','%solar-%')->count())->toBe(0);
    expect(MediaPreset::whereIn('key', ['solar-demo-card','solar-demo-thumb'])->count())->toBe(0);
    expect(CmsForm::where('key', 'bao-gia-solar')->exists())->toBeFalse();
    expect(Menu::find($originalMenu->id)->name)->toBe('Original navigation');
    expect(Slider::find($originalSlider->id)->name)->toBe('Original slider');
    expect(Setting::where('key','site.name')->value('value'))->toBe('Example Site');
    $this->get('/')->assertOk()->assertSee('Example Site')->assertDontSee('Solar Demo')->assertDontSee('/forms/bao-gia-solar');
    $this->get('/san-pham')->assertOk()->assertDontSee('Solar Demo');
});

it('covers Solar archive and category pagination, stable order, filters, canonicals and draft exclusion', function () {
    (new SolarDemoSeeder($this->solarManifest))->install(true, true);
    $publishedPosts = PublishedContent::query()->where('type','post')->where('title','like','[Solar Demo]%')->orderByDesc('published_at')->orderByDesc('id')->get();
    expect($publishedPosts)->toHaveCount(75);
    expect(PublishedContent::where('type','product')->where('title','like','[Solar Demo]%')->count())->toBe(36);
    expect(Content::where('type','post')->where('slug','like','solar-%')->where('workflow','draft')->count())->toBe(8);
    expect(Content::where('type','product')->where('slug','like','solar-%')->where('workflow','draft')->count())->toBe(4);

    $seenPostPaths = [];
    foreach ([1,2,3,4] as $page) {
        $response = $this->get('/tin-tuc?page='.$page)->assertOk();
        $html = $response->getContent();
        $expected = $publishedPosts->slice(($page-1)*24, 24)->values();
        $positions = $expected->map(fn($record)=>strpos($html, e($record->title)))->all();
        expect($positions)->not->toContain(false)->and($positions)->toBe(collect($positions)->sort()->values()->all());
        preg_match_all('~href="(/tin-tuc/solar-[^"]+)"~', $html, $matches);
        expect($matches[1])->toHaveCount($expected->count());
        $seenPostPaths = array_merge($seenPostPaths, $matches[1]);
        expect($html)->toContain('rel="canonical" href="'.rtrim(config('app.url'),'/').'/tin-tuc?page='.$page.'"');
        expect($html)->not->toContain('Bản nháp kiểm thử');
        preg_match_all('~href="(/tin-tuc/solar-[^"]+)"~', $this->get('/tin-tuc?page='.$page)->getContent(), $repeatMatches);
        expect($repeatMatches[1])->toBe($matches[1]);
    }
    expect($seenPostPaths)->toHaveCount(75)->and(array_unique($seenPostPaths))->toHaveCount(75);
    $emptyArchivePage = $this->get('/tin-tuc?page=5')->assertOk()->assertSee('Chưa có nội dung phù hợp')->assertDontSee('Bài kiểm thử phân trang');
    $emptyArchivePage->assertSee('name="robots" content="noindex,follow"', false)->assertHeader('X-Robots-Tag', 'noindex, follow')->assertSee('rel="canonical" href="'.rtrim(config('app.url'),'/').'/tin-tuc"', false);
    $this->get('/tin-tuc')->assertOk()->assertSee('solar-demo-bai-073');

    $knowledge = Term::where('slug','solar-kien-thuc')->firstOrFail();
    $project = Term::where('slug','solar-tin-du-an')->firstOrFail();
    $products = Term::where('slug','solar-tam-pin-mat-troi')->firstOrFail();
    expect(app(\App\Cms\Content\QueryEngine::class)->taxonomyQuery($knowledge)->count())->toBe(38)
        ->and(app(\App\Cms\Content\QueryEngine::class)->taxonomyQuery($project)->count())->toBe(37)
        ->and(app(\App\Cms\Content\QueryEngine::class)->taxonomyQuery($products)->count())->toBe(29);
    $knowledgePath = app(\App\Cms\Routing\UrlRegistry::class)->pathForTarget('post_category',$knowledge->id,'vi');
    $knowledgePage2 = $this->get($knowledgePath.'?page=2')->assertOk()->assertSee('rel="canonical" href="'.rtrim(config('app.url'),'/').$knowledgePath.'?page=2"', false)->assertDontSee('Bản nháp kiểm thử');
    expect(substr_count($knowledgePage2->getContent(),'class="card-link"'))->toBe(14);
    $this->get($knowledgePath.'?page=3')->assertOk()->assertSee('Chưa có nội dung')->assertSee('name="robots" content="noindex,follow"', false)->assertSee('rel="canonical" href="'.rtrim(config('app.url'),'/').$knowledgePath.'"', false);
    $productPath = app(\App\Cms\Routing\UrlRegistry::class)->pathForTarget('product_category',$products->id,'vi');
    $productPage2 = $this->get($productPath.'?page=2')->assertOk()->assertSee('rel="canonical" href="'.rtrim(config('app.url'),'/').$productPath.'?page=2"', false);
    expect(substr_count($productPage2->getContent(),'class="card-link"'))->toBe(5);
    $this->get($productPath.'?page=3')->assertOk()->assertSee('Chưa có nội dung')->assertSee('name="robots" content="noindex,follow"', false)->assertSee('rel="canonical" href="'.rtrim(config('app.url'),'/').$productPath.'"', false);
    $this->get('/chuyen-muc/solar-empty-category')->assertOk()->assertSee('Chưa có nội dung');

    $filtered = $this->get('/san-pham?term='.$products->id.'&order=featured&locale=vi&page=2')->assertOk();
    $filteredHtml = $filtered->getContent();
    $filteredRecords = $filtered->baseResponse->getOriginalContent()->getData()['records'];
    expect(substr_count($filteredHtml, 'class="card-link"'))->toBe(5)
        ->and($filteredRecords->total())->toBe(29)
        ->and($filteredRecords->currentPage())->toBe(2)
        ->and($filteredRecords->url(1))->toContain('term='.$products->id)->toContain('order=featured')->toContain('locale=vi')
        ->and($filteredHtml)->toContain('value="vi"');
    expect($filteredHtml)->toContain('rel="canonical" href="'.rtrim(config('app.url'),'/').'/san-pham"')
        ->not->toContain('Bản nháp thiết bị');
    $this->get('/san-pham?page=4')->assertOk()->assertSee('Chưa có nội dung phù hợp');
});

it('renders an accessible responsive product image gallery with generated variants and replacement support', function () {
    Storage::fake('local');
    (new SolarDemoSeeder($this->solarManifest))->install(true, false, false);
    $product = Content::where('slug','solar-tam-pin-jinko-550w')->firstOrFail();
    $path = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($product->id);
    $response = $this->get($path)->assertOk()->assertSee('data-product-gallery', false)
        ->assertSee('data-gallery-main', false)->assertSee('data-gallery-prev', false)
        ->assertSee('data-gallery-next', false)->assertSee('data-gallery-zoom', false)
        ->assertSee('data-gallery-lightbox', false)->assertSee('data-gallery-thumb="0"', false);
    $galleryIds = $product->fresh()->gallery;
    expect($galleryIds)->toHaveCount(5)
        ->and(MediaVariant::whereIn('media_id',$galleryIds)->where('preset','solar-demo-thumb')->count())->toBe(5)
        ->and($response->getContent())->toContain('loading="lazy"')->toContain('hình minh họa được tạo cục bộ');
    $firstMedia = Media::findOrFail($galleryIds[0]);
    $this->get(route('cms.media',['uuid'=>$firstMedia->uuid,'variant'=>'original']))->assertOk();
    $thumbVariant = MediaVariant::where('media_id',$firstMedia->id)->where('preset','solar-demo-thumb')->firstOrFail();
    $this->get(route('cms.media',['uuid'=>$firstMedia->uuid,'variant'=>$thumbVariant->id]))->assertOk();

    $actor = User::where('email','admin@example.test')->firstOrFail();
    $media = Media::findOrFail($galleryIds[1]);
    $oldVersion = $media->version;
    $image = imagecreatetruecolor(420, 280);
    ob_start(); imagepng($image); $bytes = ob_get_clean(); imagedestroy($image);
    $stage = "staged/{$actor->id}/solar-gallery-replacement.png";
    Storage::disk('local')->put($stage,$bytes);
    $replaced = app(\App\Cms\Media\MediaManager::class)->replace($actor,$media,$stage,'Solar Demo — ảnh thay thế kiểm thử');
    expect($replaced->id)->toBe($media->id)->and($replaced->version)->toBe($oldVersion+1)->and($replaced->alt)->toContain('ảnh thay thế');
    app(\App\Cms\Media\ThumbnailService::class)->generate($replaced,MediaPreset::where('key','solar-demo-thumb')->firstOrFail());
    $this->get($path)->assertOk()->assertSee('Solar Demo — ảnh thay thế kiểm thử');

    // Mark every referenced asset private to exercise the safe no-image fallback.
    Media::whereIn('id',$galleryIds)->update(['is_private'=>true]);
    $this->get($path)->assertOk()->assertSee('Chưa có hình ảnh cho sản phẩm');
});

it('shows only published solar demo content on public routes (AC02/AC03)', function () {
    (new SolarDemoSeeder($this->solarManifest))->install(true, true, false);

    $this->get('/')->assertOk()->assertSee('Sản phẩm mới nhất')->assertSee('Solar Demo')->assertSee('/forms/bao-gia-solar');

    $this->get('/san-pham')->assertOk()->assertSee('Solar Demo')->assertDontSee('Gói giải pháp mái nhà xưởng (Draft)');
    $this->get('/tin-tuc')->assertOk()->assertSee('Solar Demo')->assertDontSee('Bài viết nháp không công khai');

    $productPath = app(\App\Cms\Routing\UrlRegistry::class)->pathFor(Content::where('slug', 'solar-tam-pin-jinko-550w')->value('id'));
    $this->get($productPath)->assertOk()->assertSee('Jinko 550W')->assertSee('Yêu cầu báo giá');

    $postPath = app(\App\Cms\Routing\UrlRegistry::class)->pathFor(Content::where('slug', 'solar-huong-dan-chon-tam-pin-mat-troi')->value('id'));
    $this->get($postPath)->assertOk()->assertSee('Mục lục')->assertSee('tấm pin mặt trời');

    $pagePath = app(\App\Cms\Routing\UrlRegistry::class)->pathFor(Content::where('slug', 'solar-lien-he-bao-gia')->value('id'));
    $this->get($pagePath)->assertOk()->assertSee('Báo giá');

    // Drafts have no public published record.
    expect(\App\Models\PublishedContent::where('content_id', Content::where('slug','solar-goi-giai-phap-nha-xuong-draft')->value('id'))->exists())->toBeFalse();
    expect(\App\Models\PublishedContent::where('content_id', Content::where('slug','solar-bai-viet-nhap')->value('id'))->exists())->toBeFalse();
});

it('submits solar quote form (AC03/AC04)', function () {
    (new SolarDemoSeeder($this->solarManifest))->install(true, false, false);
    $form = \App\Models\CmsForm::where('key', 'bao-gia-solar')->firstOrFail();

    $res = $this->post(route('cms.form.submit', $form->key), [
        'fields' => [
            'ho_ten' => 'Nguyen Van A',
            'so_dien_thoai' => '0900000000',
            'email' => 'a@example.test',
            'nhu_cau' => 'ho_gia_dinh',
            'hoa_don_dien' => '2500000',
            'ghi_chu' => 'Can tu van lap mai nha.',
        ],
        'consent' => '1',
        'website' => '',
    ]);

    $res->assertRedirect(route('cms.form', $form->key));
    $this->assertDatabaseHas('cms_leads', ['form_id' => $form->id]);
});

it('uses and restores the active assigned primary navigation during demo cleanup', function () {
    $menu = Menu::create(['key'=>'brand-navigation','name'=>'Brand navigation','locale'=>'vi','items'=>[['label'=>'Catalogue','path'=>'/catalog/product']]]);
    \App\Models\MenuAssignment::create(['location'=>'primary','locale'=>'vi','menu_id'=>$menu->id]);
    $seeder = new SolarDemoSeeder($this->solarManifest);
    $seeder->install(true, false, false);

    expect(collect(Menu::find($menu->id)->items)->pluck('label')->all())->toContain('Giải pháp','Dự án');
    $seeder->cleanup(true);
    $restoredItems = Menu::find($menu->id)->items;
    expect(Menu::find($menu->id)->name)->toBe('Brand navigation')
        ->and($restoredItems)->toHaveCount(1)
        ->and($restoredItems[0])->toMatchArray(['label'=>'Catalogue','path'=>'/catalog/product']);
});

it('proves the isolated draft preview publish homepage catalog quote and cleanup flow', function () {
    $seeder = new SolarDemoSeeder($this->solarManifest);
    $seeder->install(true, true, false);
    $actor = User::where('email','admin@example.test')->firstOrFail();
    $content = app(\App\Cms\Content\ContentService::class);

    $homeDraft = $content->saveDraft($actor, 'page', [
        'title'=>'[Solar Demo] Workflow homepage', 'slug'=>'solar-workflow-home', 'custom_path'=>'/',
        'body'=>'<p>Homepage workflow fixture</p>', 'layout'=>'boxed',
    ]);
    $preview = $content->createPreviewGrant($actor, $homeDraft);
    $this->get($preview['url'])->assertOk()->assertSee('Workflow homepage');
    $this->get('/')->assertOk()->assertDontSee('Workflow homepage');
    $content->publish($actor, $homeDraft->fresh());
    $content->setHomepage($actor, $homeDraft->fresh());
    $manifest = json_decode(file_get_contents($this->solarManifest), true);
    $manifest['ids']['contents'][] = $homeDraft->id;
    file_put_contents($this->solarManifest, json_encode($manifest));
    $this->get('/')->assertOk()->assertSee('Workflow homepage');

    $draftProduct = Content::where('slug','solar-goi-giai-phap-nha-xuong-draft')->firstOrFail();
    $this->get('/san-pham')->assertOk()->assertDontSee('Gói giải pháp mái nhà xưởng (Draft)');
    $content->publish($actor, $draftProduct);
    $this->get('/san-pham')->assertOk()->assertSee('Gói giải pháp mái nhà xưởng (Draft)');

    $this->get('/forms/bao-gia-solar')->assertOk()->assertSee('Họ và tên')->assertSee('data-cms-form')->assertSee('data-form-submit')->assertSee('aria-live="polite"', false);
    $form = CmsForm::where('key','bao-gia-solar')->firstOrFail();
    $this->from('/forms/bao-gia-solar')->post(route('cms.form.submit',$form->key),['fields'=>[],'consent'=>'1','website'=>''])->assertRedirect('/forms/bao-gia-solar');
    $this->get('/forms/bao-gia-solar')->assertOk()->assertSee('aria-invalid="true"', false)->assertSee('id="cms-field-ho_ten-error"', false);
    $this->post(route('cms.form.submit',$form->key),[
        'fields'=>['ho_ten'=>'Fixture User','so_dien_thoai'=>'0900000000','email'=>'fixture@example.test','nhu_cau'=>'ho_gia_dinh','hoa_don_dien'=>'2500000','ghi_chu'=>'Isolated release workflow'],
        'consent'=>'1','website'=>'',
    ])->assertRedirect(route('cms.form',$form->key));
    $this->assertDatabaseHas('cms_leads',['form_id'=>$form->id]);

    $seeder->cleanup(true);
    $this->get('/')->assertOk()->assertDontSee('Solar Demo')->assertDontSee('Workflow homepage')->assertDontSee('/forms/bao-gia-solar');
    $this->get('/san-pham')->assertOk()->assertDontSee('Solar Demo');
    $this->get('/forms/bao-gia-solar')->assertNotFound();
});
