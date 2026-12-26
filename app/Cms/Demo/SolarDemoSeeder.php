<?php

namespace App\Cms\Demo;

use App\Cms\Content\ContentService;
use App\Models\{CmsForm, Content, Media, Menu, Setting, Slider, Term, UrlRoute, User};
use Illuminate\Support\Facades\{DB, File, Schema, Storage};
use Illuminate\Support\Str;

final class SolarDemoSeeder
{
    public const MARKER = 'solar-demo';

    public function __construct(private ?string $manifestPathOverride = null)
    {
    }

    /** @return array<string,mixed> */
    public function install(bool $apply = false, bool $applyBrand = false): array
    {
        $manifestPath = $this->manifestPath();
        if (File::exists($manifestPath)) {
            throw new \RuntimeException('Manifest Solar demo đã tồn tại. Chạy cleanup trước hoặc dùng --replace.');
        }

        $plan = $this->plan();
        if (!$apply) {
            return ['mode' => 'dry-run', 'plan' => $plan];
        }

        $actor = $this->actor();
        $manifest = [
            'marker' => self::MARKER,
            'installed_at' => now()->toIso8601String(),
            'env' => app()->environment(),
            'db' => (string) config('database.connections.' . config('database.default') . '.database'),
            'ids' => ['media' => [], 'terms' => [], 'contents' => [], 'forms' => [], 'sliders' => [], 'menus' => []],
            'menu_backup' => null,
            'settings_backup' => [],
        ];

        return DB::transaction(function () use ($actor, $applyBrand, $manifest, $manifestPath, $plan) {
            $manifest['menu_backup'] = Menu::where('key', 'primary')->first()?->only(['name', 'items', 'locale']);
            $media = $this->createMedia($manifest);
            $terms = $this->createTerms($manifest);
            $form = $this->createForm($manifest);
            $contents = $this->createContents($actor, $media, $terms, $form, $manifest);
            $this->createSlider($media, $manifest);
            $this->updateMenu($contents, $manifest);
            if ($applyBrand) {
                $this->applyBrandSettings($manifest);
            }
            File::ensureDirectoryExists(dirname($manifestPath));
            File::put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            return ['mode' => 'applied', 'plan' => $plan, 'manifest' => $manifestPath, 'counts' => array_map(fn ($v) => is_array($v) ? count($v) : $v, $manifest['ids'])];
        });
    }

    /** @return array<string,mixed> */
    public function recoverManifest(): array
    {
        $manifestPath = $this->manifestPath();
        if (File::exists($manifestPath)) {
            throw new \RuntimeException('Manifest đã tồn tại.');
        }
        $contentIds = Content::where('slug', 'like', 'solar-%')->pluck('id')->all();
        $termIds = Term::where('slug', 'like', 'solar-%')->pluck('id')->all();
        $mediaIds = Media::where('name', 'like', 'Solar Demo -%')->pluck('id')->all();
        $formIds = CmsForm::where('key', 'bao-gia-solar')->pluck('id')->all();
        $sliderIds = Slider::where('key', 'homepage-slider')->where('name', 'like', '%Solar Demo%')->pluck('id')->all();
        $menu = Menu::where('key', 'primary')->first();
        $manifest = [
            'marker' => self::MARKER,
            'recovered_at' => now()->toIso8601String(),
            'env' => app()->environment(),
            'db' => (string) config('database.connections.' . config('database.default') . '.database'),
            'ids' => ['media' => $mediaIds, 'terms' => $termIds, 'contents' => $contentIds, 'forms' => $formIds, 'sliders' => $sliderIds, 'menus' => $menu ? [$menu->id] : []],
            'menu_backup' => null,
            'settings_backup' => [],
        ];
        File::ensureDirectoryExists(dirname($manifestPath));
        File::put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return ['mode' => 'recovered', 'manifest' => $manifestPath, 'counts' => array_map(fn ($v) => is_array($v) ? count($v) : $v, $manifest['ids'])];
    }

    /** @return array<string,mixed> */
    public function cleanup(bool $apply = false): array
    {
        $manifestPath = $this->manifestPath();
        if (!File::exists($manifestPath)) {
            throw new \RuntimeException('Không tìm thấy manifest Solar demo. Chạy recover trước.');
        }
        $manifest = json_decode(File::get($manifestPath), true);
        if (!is_array($manifest) || ($manifest['marker'] ?? '') !== self::MARKER) {
            throw new \RuntimeException('Manifest Solar demo không hợp lệ.');
        }
        $summary = ['media' => count($manifest['ids']['media'] ?? []), 'terms' => count($manifest['ids']['terms'] ?? []), 'contents' => count($manifest['ids']['contents'] ?? []), 'forms' => count($manifest['ids']['forms'] ?? []), 'sliders' => count($manifest['ids']['sliders'] ?? []), 'menu_restore' => !empty($manifest['menu_backup'])];
        if (!$apply) {
            return ['mode' => 'dry-run', 'cleanup' => $summary];
        }

        DB::transaction(function () use ($manifest, $manifestPath) {
            $contentIds = array_map('intval', $manifest['ids']['contents'] ?? []);
            if ($contentIds) {
                foreach (['published_term_links','published_field_values','published_contents','canonical_urls','url_registry','content_revisions','content_preview_tokens','products','posts','pages','custom_entries','cms_homepages'] as $table) {
                    if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                        $col = $table === 'content_revisions' ? 'content_id' : 'content_id';
                        try { DB::table($table)->whereIn('content_id', $contentIds)->delete(); } catch (\Throwable $e) {}
                    }
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('contents')) {
                    DB::table('contents')->whereIn('id', $contentIds)->delete();
                }
            }
            foreach (($manifest['ids']['sliders'] ?? []) as $id) { Slider::whereKey($id)->delete(); }
            foreach (($manifest['ids']['forms'] ?? []) as $id) { DB::table('cms_leads')->where('form_id', $id)->delete(); CmsForm::whereKey($id)->delete(); }
            foreach (($manifest['ids']['terms'] ?? []) as $id) { DB::table('published_term_links')->where('term_id', $id)->delete(); Term::whereKey($id)->delete(); }
            foreach (($manifest['ids']['media'] ?? []) as $id) {
                $media = Media::find($id);
                if ($media) {
                    $dir = dirname($media->path);
                    Storage::disk($media->disk)->deleteDirectory($dir);
                    if (Schema::hasTable('media_variants')) {
                        DB::table('media_variants')->where('media_id', $media->id)->delete();
                    }
                    $media->delete();
                }
            }
            if (!empty($manifest['menu_backup'])) {
                Menu::where('key', 'primary')->update($manifest['menu_backup']);
            }
            foreach (($manifest['settings_backup'] ?? []) as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
            File::delete($manifestPath);
        });

        return ['mode' => 'applied', 'cleanup' => $summary];
    }

    private function manifestPath(): string
    {
        return $this->manifestPathOverride ?: storage_path('app/demo/solar-demo-manifest.json');
    }

    /** @return array<string,mixed> */
    private function plan(): array
    {
        return [
            'terms' => 7,
            'media' => 8,
            'products' => 5,
            'posts' => 3,
            'pages' => 4,
            'forms' => 1,
            'sliders' => 1,
            'menu' => 'update primary',
            'notes' => ['Không xóa dữ liệu không thuộc manifest', 'Draft/published đều có để test AC02'],
        ];
    }

    private function actor(): User
    {
        $actor = User::where('role', 'super_admin')->first() ?? User::first();
        if (!$actor) {
            throw new \RuntimeException('Không tìm thấy user admin để tạo fixture.');
        }
        return $actor;
    }

    private function makeImage(string $label, string $bg, string $fg): string
    {
        $w = 1280; $h = 720;
        $img = imagecreatetruecolor($w, $h);
        $bgc = $this->hex($img, $bg);
        $fgc = $this->hex($img, $fg);
        $acc = $this->hex($img, '#F59E0B');
        imagefilledrectangle($img, 0, 0, $w, $h, $bgc);
        imagefilledrectangle($img, 0, 0, $w, 120, $this->hex($img, '#0F172A'));
        imagefilledrectangle($img, 60, 500, 520, 560, $acc);
        for ($i = 0; $i < 5; $i++) {
            imagefilledrectangle($img, 700 + ($i * 70), 220 + ($i * 10), 760 + ($i * 70), 420 + ($i * 10), $fgc);
        }
        $text = mb_strtoupper($label);
        imagestring($img, 5, 60, 45, 'SOLAR DEMO', $acc);
        imagestring($img, 5, 60, 580, $text, $this->hex($img, '#FFFFFF'));
        imagestring($img, 4, 60, 620, 'Du lieu kiem thu - khong dung production', $this->hex($img, '#D1D5DB'));
        ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
        return $bytes;
    }

    private function hex($img, string $hex): int
    {
        $hex = ltrim($hex, '#');
        return imagecolorallocate($img, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
    }

    /** @param array<string,mixed> $manifest */
    private function createMedia(array &$manifest): array
    {
        $defs = [
            'hero' => ['Solar Demo - Hero mai nha', '#0B3D2E', '#7DD3AE'],
            'panel' => ['Solar Demo - Tam pin', '#1F2937', '#93C5FD'],
            'inverter' => ['Solar Demo - Inverter', '#111827', '#FDBA74'],
            'battery' => ['Solar Demo - Pin luu tru', '#172554', '#A5B4FC'],
            'project' => ['Solar Demo - Du an nha xuong', '#78350F', '#FDE68A'],
            'contact' => ['Solar Demo - Tu van lap dat', '#064E3B', '#86EFAC'],
            'blog' => ['Solar Demo - Kien thuc dien mat troi', '#0C4A6E', '#7DD3FC'],
            'solution' => ['Solar Demo - Giai phap doanh nghiep', '#312E81', '#C4B5FD'],
        ];
        $out = [];
        foreach ($defs as $key => [$label, $bg, $fg]) {
            $bytes = $this->makeImage($label, $bg, $fg);
            $uuid = (string) Str::uuid();
            $path = "media/{$uuid}/v1/original.png";
            Storage::disk('local')->put($path, $bytes);
            $media = Media::create([
                'uuid' => $uuid,
                'name' => $label . '.png',
                'alt' => $label,
                'disk' => 'local',
                'path' => $path,
                'mime' => 'image/png',
                'width' => 1280,
                'height' => 720,
                'size' => strlen($bytes),
                'sha256' => hash('sha256', $bytes),
                'version' => 1,
                'is_private' => false,
                'status' => 'ready',
                'uploaded_by' => $this->actor()->id,
            ]);
            $manifest['ids']['media'][] = $media->id;
            $out[$key] = $media;
        }
        return $out;
    }

    /** @param array<string,mixed> $manifest */
    private function createTerms(array &$manifest): array
    {
        $defs = [
            ['taxonomy' => 'product_category', 'name' => '[Solar Demo] Tấm pin mặt trời', 'slug' => 'solar-tam-pin-mat-troi'],
            ['taxonomy' => 'product_category', 'name' => '[Solar Demo] Inverter', 'slug' => 'solar-inverter'],
            ['taxonomy' => 'product_category', 'name' => '[Solar Demo] Pin lưu trữ', 'slug' => 'solar-pin-luu-tru'],
            ['taxonomy' => 'product_category', 'name' => '[Solar Demo] Phụ kiện & giải pháp', 'slug' => 'solar-phu-kien-giai-phap'],
            ['taxonomy' => 'post_category', 'name' => '[Solar Demo] Kiến thức Solar', 'slug' => 'solar-kien-thuc'],
            ['taxonomy' => 'post_category', 'name' => '[Solar Demo] Tin dự án', 'slug' => 'solar-tin-du-an'],
            ['taxonomy' => 'tag', 'name' => '[Solar Demo] Hộ gia đình', 'slug' => 'solar-ho-gia-dinh'],
        ];
        $out = [];
        foreach ($defs as $def) {
            $term = Term::create($def + ['noindex' => false]);
            $manifest['ids']['terms'][] = $term->id;
            $out[$def['slug']] = $term;
        }
        return $out;
    }

    /** @param array<string,mixed> $manifest */
    private function createForm(array &$manifest): CmsForm
    {
        $form = CmsForm::create([
            'key' => 'bao-gia-solar',
            'name' => '[Solar Demo] Báo giá điện mặt trời',
            'enabled' => true,
            'consent_label' => 'Tôi đồng ý để Solar Demo liên hệ tư vấn theo thông tin đã gửi.',
            'retention_days' => 90,
            'fields' => [
                ['key' => 'ho_ten', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true],
                ['key' => 'so_dien_thoai', 'label' => 'Số điện thoại', 'type' => 'phone', 'required' => true],
                ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => false],
                ['key' => 'nhu_cau', 'label' => 'Nhu cầu', 'type' => 'select', 'required' => true, 'choices' => ['ho_gia_dinh' => 'Hộ gia đình', 'doanh_nghiep' => 'Doanh nghiệp', 'nha_xuong' => 'Nhà xưởng']],
                ['key' => 'hoa_don_dien', 'label' => 'Hóa đơn điện/tháng (VND)', 'type' => 'number', 'required' => false],
                ['key' => 'ghi_chu', 'label' => 'Ghi chú', 'type' => 'textarea', 'required' => false],
            ],
        ]);
        $manifest['ids']['forms'][] = $form->id;
        return $form;
    }

    /** @param array<string,mixed> $manifest */
    private function createContents(User $actor, array $media, array $terms, CmsForm $form, array &$manifest): array
    {
        $svc = app(ContentService::class);
        $out = [];

        $make = function (string $type, array $data, bool $publish = true) use ($svc, $actor, &$manifest, &$out) {
            $content = $svc->saveDraft($actor, $type, $data);
            if ($publish) {
                $svc->publish($actor, $content->fresh());
            }
            $manifest['ids']['contents'][] = $content->id;
            $out[$type . ':' . $data['slug']] = $content->fresh();
            return $out[$type . ':' . $data['slug']];
        };

        $p1 = $make('product', [
            'title' => '[Solar Demo] Tấm pin Jinko 550W',
            'slug' => 'solar-tam-pin-jinko-550w',
            'excerpt' => 'Tấm pin hiệu suất cao cho hộ gia đình và doanh nghiệp, tối ưu diện tích mái.',
            'body' => '<p>Tấm pin Jinko 550W phù hợp hệ thống mái nhà dân dụng và nhà xưởng. Hiệu suất ổn định, bảo hành rõ ràng.</p><h2>Thông số nổi bật</h2><ul><li>Công suất: 550W</li><li>Hiệu suất: 21.3%</li><li>Bảo hành sản phẩm: 12 năm</li></ul><p><a href="/forms/bao-gia-solar">Yêu cầu báo giá</a></p>',
            'featured_media_id' => $media['panel']->id,
            'gallery' => [$media['panel']->id, $media['hero']->id],
            'term_id' => $terms['solar-tam-pin-mat-troi']->id,
            'sku' => 'SOLAR-JINKO-550W',
            'price' => 3250000,
            'sale_price' => 2990000,
            'currency' => 'VND',
            'featured' => true,
            'layout' => 'boxed',
            'seo_title' => 'Tấm pin Jinko 550W | Solar Demo',
            'seo_description' => 'Tấm pin Jinko 550W hiệu suất cao, phù hợp lắp điện mặt trời hộ gia đình và doanh nghiệp.',
        ]);

        $p2 = $make('product', [
            'title' => '[Solar Demo] Inverter Huawei 8kW',
            'slug' => 'solar-inverter-huawei-8kw',
            'excerpt' => 'Inverter hòa lưới thông minh, theo dõi sản lượng dễ dàng.',
            'body' => '<p>Huawei 8kW giúp chuyển đổi điện DC sang AC ổn định, phù hợp hệ gia đình lớn.</p><ul><li>Công suất: 8kW</li><li>MPPT: 2</li><li>Bảo hành: 10 năm</li></ul>',
            'featured_media_id' => $media['inverter']->id,
            'gallery' => [$media['inverter']->id, $media['solution']->id],
            'term_id' => $terms['solar-inverter']->id,
            'sku' => 'SOLAR-HUAWEI-8KW',
            'price' => 28500000,
            'currency' => 'VND',
            'featured' => true,
            'layout' => 'boxed',
            'seo_title' => 'Inverter Huawei 8kW | Solar Demo',
            'seo_description' => 'Inverter Huawei 8kW cho hệ thống điện mặt trời hộ gia đình và doanh nghiệp.',
        ]);

        $p3 = $make('product', [
            'title' => '[Solar Demo] Pin lưu trữ LiFePO4 10kWh',
            'slug' => 'solar-pin-luu-tru-lifepo4-10kwh',
            'excerpt' => 'Lưu trữ điện an toàn, dùng khi mất điện hoặc ban đêm.',
            'body' => '<p>Pin LiFePO4 10kWh giúp tối ưu tự dùng điện mặt trời.</p><ul><li>Dung lượng: 10kWh</li><li>Công nghệ: LiFePO4</li><li>Chu kỳ: 6000+</li></ul>',
            'featured_media_id' => $media['battery']->id,
            'gallery' => [$media['battery']->id],
            'term_id' => $terms['solar-pin-luu-tru']->id,
            'sku' => 'SOLAR-LFP-10KWH',
            'price' => 69000000,
            'currency' => 'VND',
            'featured' => false,
            'layout' => 'boxed',
            'seo_title' => 'Pin lưu trữ LiFePO4 10kWh | Solar Demo',
            'seo_description' => 'Pin lưu trữ LiFePO4 10kWh cho hệ thống điện mặt trời.',
        ]);

        $p4 = $make('product', [
            'title' => '[Solar Demo] Bộ phụ kiện lắp đặt Solar',
            'slug' => 'solar-bo-phu-kien-lap-dat',
            'excerpt' => 'Thanh rail, kẹp, cáp và phụ kiện lắp đặt tiêu chuẩn.',
            'body' => '<p>Bộ phụ kiện phù hợp mái tôn và mái bê tông. Đầy đủ vật tư cho kỹ thuật lắp đặt.</p>',
            'featured_media_id' => $media['solution']->id,
            'gallery' => [$media['solution']->id, $media['project']->id],
            'term_id' => $terms['solar-phu-kien-giai-phap']->id,
            'sku' => 'SOLAR-MOUNT-KIT',
            'price' => 8500000,
            'currency' => 'VND',
            'featured' => false,
            'layout' => 'boxed',
        ]);

        $p5 = $make('product', [
            'title' => '[Solar Demo] Gói giải pháp mái nhà xưởng (Draft)',
            'slug' => 'solar-goi-giai-phap-nha-xuong-draft',
            'excerpt' => 'Bản nháp dùng để kiểm tra quy tắc không hiển thị draft.',
            'body' => '<p>Draft - không nên hiển thị ở public.</p>',
            'featured_media_id' => $media['project']->id,
            'term_id' => $terms['solar-phu-kien-giai-phap']->id,
            'sku' => 'SOLAR-FACTORY-DRAFT',
            'price' => 150000000,
            'currency' => 'VND',
            'layout' => 'boxed',
        ], false);

        $post1 = $make('post', [
            'title' => '[Solar Demo] Hướng dẫn chọn tấm pin mặt trời cho hộ gia đình',
            'slug' => 'solar-huong-dan-chon-tam-pin-mat-troi',
            'excerpt' => 'Các tiêu chí chọn tấm pin: công suất, hiệu suất, bảo hành và diện tích mái.',
            'body' => '<h2>Vì sao cần chọn đúng tấm pin</h2><p>Chọn đúng tấm pin giúp hệ thống hoạt động ổn định và tối ưu chi phí.</p><h2>Công suất và diện tích mái</h2><p>Mái lớn có thể dùng tấm công suất cao để giảm số lượng tấm.</p><h2>Bảo hành và thương hiệu</h2><p>Nên ưu tiên hãng có bảo hành rõ ràng và dịch vụ tại Việt Nam.</p><h2>Kết luận</h2><p>Liên hệ Solar Demo để được tư vấn cấu hình phù hợp.</p>',
            'featured_media_id' => $media['blog']->id,
            'term_id' => $terms['solar-kien-thuc']->id,
            'related_ids' => [$p1->id, $p2->id],
            'layout' => 'boxed',
            'seo_title' => 'Hướng dẫn chọn tấm pin mặt trời | Solar Demo',
            'seo_description' => 'Hướng dẫn chọn tấm pin mặt trời cho hộ gia đình theo công suất, hiệu suất và bảo hành.',
        ]);

        $post2 = $make('post', [
            'title' => '[Solar Demo] Điện mặt trời giúp doanh nghiệp tiết kiệm thế nào',
            'slug' => 'solar-dien-mat-troi-cho-doanh-nghiep',
            'excerpt' => 'Giảm hóa đơn điện giờ cao điểm và tăng tính chủ động năng lượng.',
            'body' => '<h2>Lợi ích chi phí</h2><p>Doanh nghiệp dùng nhiều điện ban ngày sẽ tận dụng tốt sản lượng solar.</p><h2>Hình ảnh thương hiệu</h2><p>Hệ thống solar thể hiện cam kết năng lượng sạch.</p>',
            'featured_media_id' => $media['project']->id,
            'term_id' => $terms['solar-tin-du-an']->id,
            'related_ids' => [$p4->id],
            'layout' => 'boxed',
        ]);

        $post3 = $make('post', [
            'title' => '[Solar Demo] Bài viết nháp không công khai',
            'slug' => 'solar-bai-viet-nhap',
            'excerpt' => 'Draft dùng để kiểm tra public không lộ.',
            'body' => '<p>Draft.</p>',
            'featured_media_id' => $media['blog']->id,
            'term_id' => $terms['solar-kien-thuc']->id,
            'layout' => 'boxed',
        ], false);

        $about = $make('page', [
            'title' => '[Solar Demo] Giới thiệu',
            'slug' => 'solar-gioi-thieu',
            'excerpt' => 'Solar Demo là dữ liệu kiểm thử cho website điện mặt trời.',
            'body' => '<p>Chúng tôi cung cấp giải pháp điện mặt trời cho hộ gia đình và doanh nghiệp.</p><p>Trang này là dữ liệu demo để kiểm thử CMS.</p>',
            'featured_media_id' => $media['hero']->id,
            'layout' => 'boxed',
            'seo_title' => 'Giới thiệu | Solar Demo',
            'seo_description' => 'Giới thiệu giải pháp điện mặt trời Solar Demo.',
        ]);

        $solutions = $make('page', [
            'title' => '[Solar Demo] Giải pháp điện mặt trời',
            'slug' => 'solar-giai-phap',
            'excerpt' => 'Giải pháp theo nhu cầu: hộ gia đình, doanh nghiệp, nhà xưởng.',
            'body' => '<h2>Hộ gia đình</h2><p>Tối ưu hóa đơn điện, lắp nhanh, vận hành đơn giản.</p><h2>Doanh nghiệp</h2><p>Giảm chi phí giờ cao điểm, tăng hình ảnh xanh.</p><h2>Nhà xưởng</h2><p>Tận dụng mái lớn, công suất cao.</p><p><a href="/forms/bao-gia-solar">Nhận báo giá</a></p>',
            'featured_media_id' => $media['solution']->id,
            'gallery' => [$media['hero']->id, $media['project']->id],
            'layout' => 'full',
            'related_ids' => [$p1->id, $p2->id, $post1->id],
        ]);

        $projects = $make('page', [
            'title' => '[Solar Demo] Dự án thực tế',
            'slug' => 'solar-du-an-thuc-te',
            'excerpt' => 'Một số dự án demo minh họa khả năng trình bày nội dung.',
            'body' => '<p>Dự án mái nhà xưởng 200kWp (demo).</p><p>Dự án hộ gia đình 10kWp (demo).</p>',
            'featured_media_id' => $media['project']->id,
            'layout' => 'boxed',
        ]);

        $contact = $make('page', [
            'title' => '[Solar Demo] Liên hệ báo giá',
            'slug' => 'solar-lien-he-bao-gia',
            'excerpt' => 'Để lại thông tin để nhận tư vấn và báo giá điện mặt trời.',
            'body' => '<p>Hotline: 0900 000 000 (demo). Email: solar-demo@example.test.</p><p>Điền form bên dưới để được tư vấn.</p>',
            'featured_media_id' => $media['contact']->id,
            'layout' => 'boxed',
            'blocks' => [
                ['type' => 'form', 'data' => ['name' => $form->key]],
            ],
        ]);

        // Update relations after all exist
        $svc->saveDraft($actor, 'product', [
            'title' => '[Solar Demo] Tấm pin Jinko 550W',
            'slug' => 'solar-tam-pin-jinko-550w',
            'excerpt' => 'Tấm pin hiệu suất cao cho hộ gia đình và doanh nghiệp, tối ưu diện tích mái.',
            'body' => '<p>Tấm pin Jinko 550W phù hợp hệ thống mái nhà dân dụng và nhà xưởng. Hiệu suất ổn định, bảo hành rõ ràng.</p><h2>Thông số nổi bật</h2><ul><li>Công suất: 550W</li><li>Hiệu suất: 21.3%</li><li>Bảo hành sản phẩm: 12 năm</li></ul><p><a href="/forms/bao-gia-solar">Yêu cầu báo giá</a></p>',
            'featured_media_id' => $media['panel']->id,
            'gallery' => [$media['panel']->id, $media['hero']->id],
            'term_id' => $terms['solar-tam-pin-mat-troi']->id,
            'sku' => 'SOLAR-JINKO-550W',
            'price' => 3250000,
            'sale_price' => 2990000,
            'currency' => 'VND',
            'featured' => true,
            'layout' => 'boxed',
            'related_ids' => [$post1->id, $p2->id],
            'seo_title' => 'Tấm pin Jinko 550W | Solar Demo',
            'seo_description' => 'Tấm pin Jinko 550W hiệu suất cao, phù hợp lắp điện mặt trời hộ gia đình và doanh nghiệp.',
        ], $p1->fresh(), $p1->fresh()->lock_version);
        $svc->publish($actor, $p1->fresh());

        return $out;
    }

    /** @param array<string,mixed> $manifest */
    private function createSlider(array $media, array &$manifest): void
    {
        $slider = Slider::updateOrCreate(
            ['key' => 'homepage-slider'],
            [
                'name' => '[Solar Demo] Homepage Slider',
                'active' => true,
                'autoplay' => true,
                'delay' => 4500,
                'loop' => true,
                'items' => [
                    ['image_id' => $media['hero']->id, 'title' => 'Điện mặt trời cho mái nhà Việt', 'subtitle' => 'Giảm hóa đơn điện, tăng chủ động năng lượng', 'link' => '/catalog/product'],
                    ['image_id' => $media['project']->id, 'title' => 'Giải pháp cho doanh nghiệp', 'subtitle' => 'Tối ưu chi phí vận hành với hệ thống solar', 'link' => '/solar-giai-phap'],
                    ['image_id' => $media['contact']->id, 'title' => 'Nhận báo giá trong 24h', 'subtitle' => 'Đội ngũ tư vấn Solar Demo hỗ trợ nhanh', 'link' => '/forms/bao-gia-solar'],
                ],
                'display_config' => ['style' => 'full'],
            ]
        );
        $manifest['ids']['sliders'][] = $slider->id;
    }

    /** @param array<string,mixed> $manifest */
    private function updateMenu(array $contents, array &$manifest): void
    {
        $menu = Menu::firstOrCreate(['key' => 'primary'], ['name' => 'Menu chính', 'locale' => 'vi', 'items' => []]);
        $manifest['ids']['menus'][] = $menu->id;
        $items = [
            ['label' => 'Trang chủ', 'path' => '/'],
            ['label' => 'Sản phẩm', 'path' => '/catalog/product'],
            ['label' => 'Giải pháp', 'content_id' => $contents['page:solar-giai-phap']->id],
            ['label' => 'Dự án', 'content_id' => $contents['page:solar-du-an-thuc-te']->id],
            ['label' => 'Tin tức', 'path' => '/catalog/post'],
            ['label' => 'Liên hệ báo giá', 'content_id' => $contents['page:solar-lien-he-bao-gia']->id],
        ];
        $menu->update(['name' => 'Menu chính', 'items' => $items, 'locale' => 'vi']);
    }

    /** @param array<string,mixed> $manifest */
    private function applyBrandSettings(array &$manifest): void
    {
        $pairs = [
            'site.name' => 'Solar Demo',
            'site.description' => 'Giải pháp điện mặt trời cho hộ gia đình và doanh nghiệp. Dữ liệu demo kiểm thử CMS.',
            'site.footer' => 'Solar Demo - Dữ liệu kiểm thử. Không phải website production.',
            'site.hotline' => '0900 000 000',
        ];
        foreach ($pairs as $key => $value) {
            $existing = Setting::where('key', $key)->first();
            $manifest['settings_backup'][$key] = $existing?->value;
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
