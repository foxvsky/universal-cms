<?php

use App\Cms\Demo\SolarDemoSeeder;
use App\Models\{Content, Media, MediaVariant, PublishedContent, Term, UrlRoute, User};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB, Storage};

uses(DatabaseTransactions::class);

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Run only against the dedicated MySQL Solar QA database.');
    }
    Storage::fake('local');
    $this->solarManifest = storage_path('app/demo/solar-demo-manifest.mysql-testing.json');
    @unlink($this->solarManifest);
    User::firstOrCreate(['email' => 'solar-mysql-qa@example.test'], ['name' => 'Solar MySQL QA', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
});

afterEach(function () {
    @unlink($this->solarManifest ?? storage_path('app/demo/solar-demo-manifest.mysql-testing.json'));
});

it('verifies the full Solar pagination, category, gallery and cleanup fixture on isolated MySQL', function () {
    $seeder = new SolarDemoSeeder($this->solarManifest);
    $result = $seeder->install(true, false);
    expect($result['counts']['media'])->toBe(8)
        ->and(PublishedContent::where('type','post')->count())->toBe(75)
        ->and(PublishedContent::where('type','product')->count())->toBe(36)
        ->and(Content::where('type','post')->where('workflow','draft')->count())->toBe(8)
        ->and(Content::where('type','product')->where('workflow','draft')->count())->toBe(4);

    $seenPostPaths = [];
    foreach ([1, 2, 3, 4] as $page) {
        $response = $this->get('/tin-tuc?page='.$page)->assertOk()->assertSee('rel="canonical"', false)->assertDontSee('Bản nháp kiểm thử');
        preg_match_all('~href="(/tin-tuc/solar-[^"]+)"~', $response->getContent(), $matches);
        $seenPostPaths = array_merge($seenPostPaths, $matches[1]);
    }
    expect($seenPostPaths)->toHaveCount(75)->and(array_unique($seenPostPaths))->toHaveCount(75);
    $this->get('/tin-tuc?page=5')->assertOk()->assertSee('Chưa có nội dung phù hợp');
    $knowledge = Term::where('slug','solar-kien-thuc')->firstOrFail();
    $productCategory = Term::where('slug','solar-tam-pin-mat-troi')->firstOrFail();
    expect(app(\App\Cms\Content\QueryEngine::class)->taxonomyQuery($knowledge)->count())->toBe(38)
        ->and(app(\App\Cms\Content\QueryEngine::class)->taxonomyQuery($productCategory)->count())->toBe(29);
    $knowledgePath = app(\App\Cms\Routing\UrlRegistry::class)->pathForTarget('post_category',$knowledge->id,'vi');
    $this->get($knowledgePath.'?page=2')->assertOk()->assertSee('page=2')->assertDontSee('Bản nháp kiểm thử');
    $this->get('/chuyen-muc/solar-empty-category')->assertOk()->assertSee('Chưa có nội dung');

    $product = Content::where('slug','solar-tam-pin-jinko-550w')->firstOrFail();
    $this->get(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($product->id))
        ->assertOk()->assertSee('data-product-gallery', false)->assertSee('data-gallery-prev', false)
        ->assertSee('data-gallery-next', false)->assertSee('data-gallery-lightbox', false);
    expect($product->gallery)->toHaveCount(5);
    $firstMedia = Media::findOrFail($product->gallery[0]);
    $this->get(route('cms.media',['uuid'=>$firstMedia->uuid,'variant'=>'original']))->assertOk();
    $variant = MediaVariant::where('media_id',$firstMedia->id)->where('preset','solar-demo-thumb')->firstOrFail();
    $this->get(route('cms.media',['uuid'=>$firstMedia->uuid,'variant'=>$variant->id]))->assertOk();

    $seeder->cleanup(true);
    expect(Content::where('slug','like','solar-%')->count())->toBe(0)
        ->and(Media::where('name','like','Solar Demo -%')->count())->toBe(0)
        ->and(Term::where('slug','like','solar-%')->count())->toBe(0)
        ->and(UrlRoute::where('path','like','%solar-%')->count())->toBe(0);
});
