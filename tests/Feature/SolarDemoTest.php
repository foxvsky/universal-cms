<?php

use App\Cms\Demo\SolarDemoSeeder;
use App\Models\{CmsForm, Content, Media, Menu, Slider, Term, User};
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
    $svc = new SolarDemoSeeder($this->solarManifest);
    $result = $svc->install(true, true);

    expect($result['mode'])->toBe('applied');
    expect(Term::where('slug', 'like', 'solar-%')->count())->toBeGreaterThanOrEqual(7);
    expect(Media::where('name', 'like', 'Solar Demo -%')->count())->toBe(8);
    expect(Content::where('slug', 'like', 'solar-%')->count())->toBe(12);
    expect(CmsForm::where('key', 'bao-gia-solar')->exists())->toBeTrue();
    expect(Slider::where('key', 'homepage-slider')->where('active', true)->exists())->toBeTrue();
    $menu = Menu::where('key', 'primary')->first();
    expect(collect($menu->items)->pluck('label')->all())->toContain('Sản phẩm', 'Liên hệ báo giá');

    // Drafts exist but are not public.
    $draft = Content::where('slug', 'solar-goi-giai-phap-nha-xuong-draft')->firstOrFail();
    expect(\App\Models\PublishedContent::where('content_id', $draft->id)->exists())->toBeFalse();

    $cleanup = $svc->cleanup(true);
    expect($cleanup['mode'])->toBe('applied');
    expect(Term::where('slug', 'like', 'solar-%')->count())->toBe(0);
    expect(Content::where('slug', 'like', 'solar-%')->count())->toBe(0);
    expect(CmsForm::where('key', 'bao-gia-solar')->exists())->toBeFalse();
});

it('shows only published solar demo content on public routes (AC02/AC03)', function () {
    (new SolarDemoSeeder($this->solarManifest))->install(true, false);

    $this->get('/')->assertOk()->assertSee('Sản phẩm điện mặt trời')->assertSee('Solar Demo');

    $this->get('/catalog/product')->assertOk()->assertSee('Solar Demo')->assertDontSee('Gói giải pháp mái nhà xưởng (Draft)');
    $this->get('/catalog/post')->assertOk()->assertSee('Solar Demo')->assertDontSee('Bài viết nháp không công khai');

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
    (new SolarDemoSeeder($this->solarManifest))->install(true, false);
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
