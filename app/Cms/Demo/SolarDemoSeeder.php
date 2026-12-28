<?php

namespace App\Cms\Demo;

use App\Cms\Content\ContentService;
use App\Models\{CmsForm, Content, Media, MediaPreset, Menu, Setting, Slider, Term, UrlRoute, User};
use Illuminate\Support\Facades\{DB, File, Schema, Storage};
use Illuminate\Support\Str;

final class SolarDemoSeeder
{
    public const MARKER = 'solar-demo';

    public function __construct(private ?string $manifestPathOverride = null)
    {
    }

    /** @return array<string,mixed> */
    public function install(bool $apply = false, bool $applyBrand = false, bool $includePaginationFixtures = true): array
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
            'ids' => ['media' => [], 'media_presets' => [], 'terms' => [], 'contents' => [], 'forms' => [], 'sliders' => [], 'menus' => []],
            'menu_backup' => null,
            'menu_created' => false,
            'slider_backup' => null,
            'slider_created' => false,
            'settings_backup' => [],
        ];

        return DB::transaction(function () use ($actor, $applyBrand, $includePaginationFixtures, $manifest, $manifestPath, $plan) {
            $existingMenu = app(\App\Cms\Appearance\MenuResolver::class)->activeMenu('primary', 'vi');
            $manifest['menu_backup'] = $existingMenu?->only(['name', 'items', 'locale']);
            $manifest['menu_backup_id'] = $existingMenu?->id;
            $manifest['menu_created'] = !$existingMenu;
            $existingSlider = Slider::where('key', 'homepage-slider')->first();
            $manifest['slider_backup'] = $existingSlider?->only(['name', 'items', 'autoplay', 'delay', 'loop', 'active', 'display_config']);
            $manifest['slider_created'] = !$existingSlider;
            $presets = $this->createMediaPresets($manifest);
            $media = $this->createMedia($manifest);
            $this->generateDemoVariants($media, $presets);
            $terms = $this->createTerms($manifest);
            $form = $this->createForm($manifest);
            $contents = $this->createContents($actor, $media, $terms, $form, $manifest, $includePaginationFixtures);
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
        $mediaPresetIds = MediaPreset::whereIn('key', ['solar-demo-card', 'solar-demo-thumb'])->pluck('id')->all();
        $formIds = CmsForm::where('key', 'bao-gia-solar')->pluck('id')->all();
        $sliderIds = Slider::where('key', 'homepage-slider')->where('name', 'like', '%Solar Demo%')->pluck('id')->all();
        $menu = Menu::where('key', 'primary')->first();
        $manifest = [
            'marker' => self::MARKER,
            'recovered_at' => now()->toIso8601String(),
            'env' => app()->environment(),
            'db' => (string) config('database.connections.' . config('database.default') . '.database'),
            'ids' => ['media' => $mediaIds, 'media_presets' => $mediaPresetIds, 'terms' => $termIds, 'contents' => $contentIds, 'forms' => $formIds, 'sliders' => $sliderIds, 'menus' => $menu ? [$menu->id] : []],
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
        $summary = ['media' => count($manifest['ids']['media'] ?? []), 'media_presets' => count($manifest['ids']['media_presets'] ?? []), 'terms' => count($manifest['ids']['terms'] ?? []), 'contents' => count($manifest['ids']['contents'] ?? []), 'forms' => count($manifest['ids']['forms'] ?? []), 'sliders' => count($manifest['ids']['sliders'] ?? []), 'menu_restore' => !empty($manifest['menu_backup'])];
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
            if (!empty($manifest['slider_created'])) {
                foreach (($manifest['ids']['sliders'] ?? []) as $id) { Slider::whereKey($id)->delete(); }
            }
            foreach (($manifest['ids']['forms'] ?? []) as $id) { DB::table('cms_leads')->where('form_id', $id)->delete(); CmsForm::whereKey($id)->delete(); }
            foreach (($manifest['ids']['terms'] ?? []) as $id) {
                $term = Term::find($id);
                if ($term && Schema::hasColumn('url_registry','target_kind')) {
                    $kind = match ($term->taxonomy) {
                        'post_category' => 'post_category',
                        'product_category' => 'product_category',
                        'post_tag','product_tag','tag' => 'tag',
                        default => null,
                    };
                    if ($kind) {
                        $routeIds = DB::table('url_registry')->where('target_kind',$kind)->where('target_id',$term->id)->pluck('id');
                        DB::table('canonical_urls')->where('target_kind',$kind)->where('target_id',$term->id)->delete();
                        DB::table('url_registry')->whereIn('id',$routeIds)->delete();
                    }
                }
                DB::table('published_term_links')->where('term_id', $id)->delete();
                Term::whereKey($id)->delete();
            }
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
            foreach (($manifest['ids']['media_presets'] ?? []) as $id) MediaPreset::whereKey($id)->delete();
            if (!empty($manifest['menu_backup'])) {
                Menu::whereKey($manifest['menu_backup_id'] ?? ($manifest['ids']['menus'][0] ?? null))->update($manifest['menu_backup']);
            } elseif (!empty($manifest['menu_created'])) {
                Menu::whereIn('id', $manifest['ids']['menus'] ?? [])->delete();
            }
            if (!empty($manifest['slider_backup'])) {
                Slider::whereIn('id', $manifest['ids']['sliders'] ?? [])->update($manifest['slider_backup']);
            } elseif (!empty($manifest['slider_created'])) {
                Slider::whereIn('id', $manifest['ids']['sliders'] ?? [])->delete();
            }
            foreach (($manifest['settings_backup'] ?? []) as $key => $backup) {
                if (is_array($backup) && !empty($backup['exists'])) {
                    Setting::updateOrCreate(['key' => $key], ['value' => $backup['value']]);
                } else {
                    Setting::where('key', $key)->delete();
                }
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
            'terms' => 8,
            'media' => 8,
            'media_presets' => 2,
            'published_products' => 36,
            'draft_products' => 4,
            'published_posts' => 75,
            'draft_posts' => 8,
            'pagination' => '24 per page; post categories split 38/37, primary product category has 29 published products',
            'product_gallery' => 'Each published product has 5–8 generated demo images; all demo media has descriptive alt and generated Solar Demo thumbnail variants',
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
        $ratios = [[640,360],[480,480],[480,640],[720,480],[540,720],[720,405],[600,600],[480,720]];
        $index = (int) (hexdec(substr(hash('sha256', $label), 0, 2)) % count($ratios));
        [$w, $h] = $ratios[$index];
        $img = imagecreatetruecolor($w, $h);
        $bgc = $this->hex($img, $bg);
        $fgc = $this->hex($img, $fg);
        $acc = $this->hex($img, '#F59E0B');
        imagefilledrectangle($img, 0, 0, $w, $h, $bgc);
        imagefilledrectangle($img, 0, 0, $w, (int) ($h * .16), $this->hex($img, '#0F172A'));
        imagefilledrectangle($img, (int) ($w * .05), (int) ($h * .70), (int) ($w * .48), (int) ($h * .78), $acc);
        for ($i = 0; $i < 5; $i++) {
            $left = (int) ($w * (.54 + $i * .075));
            imagefilledrectangle($img, $left, (int) ($h * (.30 + $i * .012)), min($w - 1, $left + (int) ($w * .07)), (int) ($h * .60), $fgc);
        }
        imagestring($img, 4, 18, max(8, (int) ($h * .06)), 'SOLAR DEMO', $acc);
        imagestring($img, 3, 18, (int) ($h * .84), substr(mb_strtoupper($label), 0, 48), $this->hex($img, '#FFFFFF'));
        imagestring($img, 2, 18, (int) ($h * .92), 'DU LIEU TEST - KHONG DUNG PRODUCTION', $this->hex($img, '#D1D5DB'));
        ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
        return $bytes;
    }

    /** @param array<string,mixed> $manifest @return array<string,MediaPreset> */
    private function createMediaPresets(array &$manifest): array
    {
        $presets = [];
        foreach ([
            'solar-demo-card' => [480, 360],
            'solar-demo-thumb' => [120, 120],
        ] as $key => [$width, $height]) {
            if (MediaPreset::where('key', $key)->exists()) {
                throw new \RuntimeException("Preset {$key} đã tồn tại; không ghi đè cấu hình media có sẵn.");
            }
            $preset = MediaPreset::create(['key' => $key, 'width' => $width, 'height' => $height, 'mode' => 'cover', 'quality' => 78, 'format' => 'png', 'version' => 1, 'auto' => false]);
            $manifest['ids']['media_presets'][] = $preset->id;
            $presets[$key] = $preset;
        }
        return $presets;
    }

    /** @param array<string,Media> $media @param array<string,MediaPreset> $presets */
    private function generateDemoVariants(array $media, array $presets): void
    {
        foreach ($media as $item) {
            foreach ($presets as $preset) {
                app(\App\Cms\Media\ThumbnailService::class)->generate($item, $preset);
            }
        }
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
            'hero' => ['Solar Demo - Hero mái nhà', '#0B3D2E', '#7DD3AE'],
            'panel' => ['Solar Demo - Tấm pin thử nghiệm', '#1F2937', '#93C5FD'],
            'inverter' => ['Solar Demo - Inverter thử nghiệm', '#111827', '#FDBA74'],
            'battery' => ['Solar Demo - Pin lưu trữ thử nghiệm', '#172554', '#A5B4FC'],
            'project' => ['Solar Demo - Bố cục dự án minh họa', '#78350F', '#FDE68A'],
            'contact' => ['Solar Demo - Minh họa tư vấn', '#064E3B', '#86EFAC'],
            'blog' => ['Solar Demo - Minh họa bài viết', '#0C4A6E', '#7DD3FC'],
            'solution' => ['Solar Demo - Minh họa giải pháp', '#312E81', '#C4B5FD'],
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
                'alt' => $label . ' — hình minh họa được tạo cục bộ cho kiểm thử giao diện',
                'disk' => 'local',
                'path' => $path,
                'mime' => 'image/png',
                'width' => getimagesizefromstring($bytes)[0],
                'height' => getimagesizefromstring($bytes)[1],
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
            ['taxonomy' => 'post_category', 'name' => '[Solar Demo] Danh mục rỗng kiểm thử', 'slug' => 'solar-empty-category'],
            ['taxonomy' => 'tag', 'name' => '[Solar Demo] Hộ gia đình', 'slug' => 'solar-ho-gia-dinh'],
        ];
        $out = [];
        foreach ($defs as $def) {
            $term = Term::create($def + ['noindex' => false, 'description' => 'Danh mục Solar Demo dùng kiểm tra giao diện, phân trang và nội dung đã xuất bản.']);
            $manifest['ids']['terms'][] = $term->id;
            $out[$def['slug']] = $term;
            if (Schema::hasColumn('url_registry','target_kind')) {
                $kind = match ($term->taxonomy) {
                    'post_category' => 'post_category',
                    'product_category' => 'product_category',
                    'post_tag','product_tag','tag' => 'tag',
                    default => null,
                };
                if ($kind) app(\App\Cms\Routing\UrlRegistry::class)->reserveTarget($kind,(int)$term->id,'vi',app(\App\Cms\Routing\UrlRegistry::class)->termPath($term,'vi'));
            }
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
    private function createContents(User $actor, array $media, array $terms, CmsForm $form, array &$manifest, bool $includePaginationFixtures): array
    {
        $svc = app(ContentService::class);
        $out = [];

        $productIndex = 0;
        $make = function (string $type, array $data, bool $publish = true) use ($svc, $actor, $media, &$productIndex, &$manifest, &$out) {
            if ($type === 'product') {
                $assets = array_values($media);
                $gallerySize = 5 + ($productIndex % 4);
                $start = ($productIndex * 3) % count($assets);
                $gallery = [];
                for ($offset = 0; count($gallery) < $gallerySize; $offset++) {
                    $gallery[] = $assets[($start + $offset) % count($assets)]->id;
                }
                $data['gallery'] = $gallery;
                $productIndex++;
            }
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
            'gallery' => array_map(fn ($item) => $item->id, array_slice(array_values($media), 0, 5)),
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
            'gallery' => array_map(fn ($item) => $item->id, array_slice(array_values($media), 0, 5)),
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

        // Add neutral, explicitly marked test records for pagination and taxonomy QA.
        if (!$includePaginationFixtures) return $out;
        for ($i = 1; $i <= 73; $i++) {
            $number = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $term = $i <= 37 ? $terms['solar-kien-thuc'] : $terms['solar-tin-du-an'];
            $make('post', [
                'title' => "[Solar Demo] Bài kiểm thử phân trang {$number}",
                'slug' => "solar-demo-bai-{$number}",
                'excerpt' => 'Mục dữ liệu mẫu dùng kiểm tra phân trang, thứ tự và điều hướng danh mục.',
                'body' => '<p>Nội dung giả lập được tạo cục bộ chỉ để kiểm tra giao diện CMS. Không chứa thông tin kỹ thuật hay tuyên bố thương mại.</p>',
                'featured_media_id' => array_values($media)[$i % count($media)]->id,
                'term_id' => $term->id,
                'layout' => 'boxed',
            ]);
        }
        for ($i = 1; $i <= 7; $i++) {
            $number = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $make('post', [
                'title' => "[Solar Demo] Bản nháp kiểm thử {$number}",
                'slug' => "solar-demo-draft-post-{$number}",
                'excerpt' => 'Bản nháp chỉ dùng kiểm tra việc loại trừ nội dung chưa xuất bản.',
                'body' => '<p>Dữ liệu nháp kiểm thử; không phải nội dung công khai.</p>',
                'term_id' => $terms['solar-kien-thuc']->id,
                'layout' => 'boxed',
            ], false);
        }
        for ($i = 1; $i <= 32; $i++) {
            $number = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $term = $i <= 28 ? $terms['solar-tam-pin-mat-troi'] : $terms['solar-inverter'];
            $make('product', [
                'title' => "[Solar Demo] Thiết bị kiểm thử {$number}",
                'slug' => "solar-demo-product-{$number}",
                'excerpt' => 'Sản phẩm giả lập dùng kiểm tra bố cục, thư viện ảnh và phân trang.',
                'body' => '<p>Dữ liệu thiết bị mẫu tạo cục bộ cho kiểm thử CMS; không đại diện thông số hoặc giá bán thực tế.</p>',
                'featured_media_id' => array_values($media)[$i % count($media)]->id,
                'term_id' => $term->id,
                'layout' => 'boxed',
            ]);
        }
        for ($i = 1; $i <= 3; $i++) {
            $number = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $make('product', [
                'title' => "[Solar Demo] Bản nháp thiết bị {$number}",
                'slug' => "solar-demo-draft-product-{$number}",
                'excerpt' => 'Bản nháp sản phẩm chỉ dùng kiểm tra loại trừ nội dung chưa xuất bản.',
                'body' => '<p>Dữ liệu nháp kiểm thử; không phải thông tin sản phẩm công khai.</p>',
                'term_id' => $terms['solar-tam-pin-mat-troi']->id,
                'layout' => 'boxed',
            ], false);
        }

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
                    ['image_id' => $media['hero']->id, 'title' => 'Điện mặt trời cho mái nhà Việt', 'subtitle' => 'Giảm hóa đơn điện, tăng chủ động năng lượng', 'link' => app(\App\Cms\Routing\UrlRegistry::class)->archivePath('product', 'vi')],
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
        $menu = app(\App\Cms\Appearance\MenuResolver::class)->activeMenu('primary', 'vi');
        if (!$menu) {
            $menu = Menu::firstOrCreate(['key' => 'primary'], ['name' => 'Menu chính', 'locale' => 'vi', 'items' => []]);
            $manifest['menu_created'] = true;
        }
        $manifest['ids']['menus'][] = $menu->id;
        $items = [
            ['label' => 'Trang chủ', 'path' => '/'],
            ['label' => 'Sản phẩm', 'path' => app(\App\Cms\Routing\UrlRegistry::class)->archivePath('product', 'vi')],
            ['label' => 'Giải pháp', 'content_id' => $contents['page:solar-giai-phap']->id],
            ['label' => 'Dự án', 'content_id' => $contents['page:solar-du-an-thuc-te']->id],
            ['label' => 'Tin tức', 'path' => app(\App\Cms\Routing\UrlRegistry::class)->archivePath('post', 'vi')],
            ['label' => 'Liên hệ báo giá', 'content_id' => $contents['page:solar-lien-he-bao-gia']->id],
        ];
        $menu->update(['name' => 'Menu chính', 'items' => $items, 'locale' => 'vi']);
    }

    /** @param array<string,mixed> $manifest */
    private function applyBrandSettings(array &$manifest): void
    {
        $pairs = config('cms-demo.solar.settings', []);
        foreach ($pairs as $key => $value) {
            $existing = Setting::where('key', $key)->first();
            $manifest['settings_backup'][$key] = ['exists' => (bool) $existing, 'value' => $existing?->value];
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
