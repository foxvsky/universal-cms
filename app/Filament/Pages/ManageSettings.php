<?php

namespace App\Filament\Pages;

use App\Cms\Core\Settings;
use App\Cms\Routing\UrlPatternMigration;
use App\Filament\Support\Fields;
use App\Models\Setting;
use App\Models\Media;
use App\Cms\Media\MediaUrl;
use App\Cms\Core\Security\ImageUploadSecurity;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

class ManageSettings extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $slug = 'settings/configure';
    protected static ?string $title = 'Cài đặt website';
    protected static ?string $navigationLabel = 'Cài đặt website';
    protected static string | \UnitEnum | null $navigationGroup = 'Hệ thống';
    protected string $view = 'filament.pages.manage-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    /** @var array<string, int> */
    public array $versions = [];

    public bool $hasUnsavedChanges = false;

    public function mount(): void
    {
        abort_unless(Gate::allows('viewAny', Setting::class), 403);
        $values = Settings::exportSafe();
        foreach (Settings::allowedKeys() as $key) {
            $this->versions[$key] = (int) Setting::query()->where('key', $key)->value('version');
        }
        $formState = [];
        foreach ($values as $key => $value) {
            data_set($formState, $key, $value);
        }
        $this->getSchema('form')?->fill($formState);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Thông tin website')->description('Tên, mô tả và nội dung hiển thị chung.')->columns(2)->schema([
                TextInput::make('site.name')->label('Tên website')->live()->maxLength(1000),
                Textarea::make('site.description')->label('Mô tả mặc định')->rows(3)->maxLength(1000),
                TextInput::make('site.hotline')->label('Hotline')->maxLength(1000),
                TextInput::make('site.home.eyebrow')->label('Dòng giới thiệu trang chủ')->maxLength(1000),
                Textarea::make('site.footer')->label('Nội dung chân trang')->rows(3)->maxLength(1000)->columnSpanFull(),
            ]),
            Section::make('Thương hiệu')->columns(['default' => 1, 'xl' => 3])->schema([
                Section::make('Logo website')->description('Dùng ở đầu và cuối trang · Kích thước gợi ý: 600 × 180 px, PNG hoặc WebP nền trong suốt.')->schema([
                    Placeholder::make('branding.logo.preview')->label('Xem trước đầu trang sáng')->content(fn(): HtmlString => $this->brandingPreview('light')),
                    Fields::media('site.logo_media_id', 'Logo website')->live()->publicOnly()->mediaPickerTitle('Chọn logo website'),
                ]),
                Section::make('Logo nền tối')->description('Dùng trên nền tối · Kích thước gợi ý: 600 × 180 px, PNG hoặc WebP nền trong suốt.')->schema([
                    Placeholder::make('branding.dark_logo.preview')->label('Xem trước đầu trang nền tối')->content(fn(): HtmlString => $this->brandingPreview('dark')),
                    Fields::media('site.logo_dark_media_id', 'Logo nền tối')->live()->publicOnly()->mediaPickerTitle('Chọn logo nền tối'),
                ]),
                Section::make('Biểu tượng favicon')->description('Biểu tượng trên tab trình duyệt · Kích thước gợi ý: 512 × 512 px, PNG hoặc WebP hình vuông.')->schema([
                    Placeholder::make('branding.favicon.preview')->label('Xem trước thẻ trình duyệt')->content(fn(): HtmlString => $this->brandingPreview('favicon')),
                    Fields::media('site.favicon_media_id', 'Biểu tượng favicon')->live()->publicOnly()->mediaPickerTitle('Chọn favicon'),
                ]),
            ]),
            Section::make('Nút hành động')->description('CTA chỉ nhận đường dẫn nội bộ an toàn.')->columns(2)->schema([
                TextInput::make('site.cta_label')->label('Nhãn nút')->maxLength(1000),
                TextInput::make('site.cta_path')->label('Đường dẫn nội bộ')->placeholder('/contact')->maxLength(1000),
            ]),
            Section::make('Đường dẫn nội dung')->description('Mỗi mẫu phải chứa {slug}; giữ canonical URL khi thay đổi.')->columns(3)->schema([
                TextInput::make('url.product')->label('Mẫu sản phẩm')->required()->maxLength(1000),
                TextInput::make('url.post')->label('Mẫu bài viết')->required()->maxLength(1000),
                TextInput::make('url.page')->label('Mẫu trang')->required()->maxLength(1000),
                TextInput::make('url.product_archive')->label('Danh mục sản phẩm')->required()->maxLength(240),
                TextInput::make('url.post_archive')->label('Lưu trữ bài viết')->required()->maxLength(240),
                TextInput::make('url.product_category')->label('Danh mục sản phẩm taxonomy')->required()->maxLength(240),
                TextInput::make('url.post_category')->label('Chuyên mục bài viết')->required()->maxLength(240),
                TextInput::make('url.tag')->label('Thẻ')->required()->maxLength(240),
                Toggle::make('url.page_hierarchical')->label('URL trang theo phân cấp')->formatStateUsing(fn($state)=>(string)$state==='1')->dehydrateStateUsing(fn($state)=>$state?'1':'0'),
                Toggle::make('url.taxonomy_hierarchical')->label('URL taxonomy theo phân cấp')->formatStateUsing(fn($state)=>(string)$state==='1')->dehydrateStateUsing(fn($state)=>$state?'1':'0'),
                Toggle::make('seo.index_tags')->label('Cho phép index trang tag')->formatStateUsing(fn()=>Settings::get('seo.index_tags','0')==='1')->dehydrateStateUsing(fn($state)=>$state?'1':'0'),
                Placeholder::make('url.preview')->label('Xem trước URL')->content(function(Get $get): string {
                    $product=(string)$get('url.product') ?: '/san-pham/{slug}';
                    $post=(string)$get('url.post') ?: '/tin-tuc/{slug}';
                    $page=(string)$get('url.page') ?: '/{slug}';
                    return 'Sản phẩm: '.str_replace('{slug}','mau-san-pham',$product).' · Bài viết: '.str_replace('{slug}','bai-viet-mau',$post).' · Trang: '.str_replace('{slug}','trang-mau',$page);
                })->columnSpanFull(),
            ]),
            Section::make('Media và giao diện')->columns(2)->schema([
                TextInput::make('media.cdn_url')->label('URL CDN HTTPS')->url()->maxLength(1000),
                ColorPicker::make('theme.primary')->label('Màu chính')->hex()->required(),
                ColorPicker::make('theme.secondary')->label('Màu phụ')->hex()->required(),
                TextInput::make('theme.radius')->label('Bo góc (0–32 px)')->numeric()->minValue(0)->maxValue(32)->required(),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previewUrlMigration')->label('Kiểm tra va chạm URL')->icon('heroicon-o-magnifying-glass')->visible(fn()=>\Illuminate\Support\Facades\Schema::hasColumn('url_registry','target_kind'))->action('previewUrlMigration'),
            Action::make('applyUrlMigration')->label('Áp dụng đổi URL')->color('warning')->visible(fn()=>\Illuminate\Support\Facades\Schema::hasColumn('url_registry','target_kind'))->requiresConfirmation()->modalHeading('Áp dụng URL canonical mới?')->modalDescription('Thao tác cập nhật canonical và tạo redirect 301 trong một transaction.')->action('applyUrlMigration'),
            Action::make('save')->label('Lưu cài đặt')->icon('heroicon-o-check')->action('save'),
        ];
    }

    public function save(): void
    {
        abort_unless(Gate::allows('update', Setting::query()->first() ?? new Setting), 403);
        $state = $this->getSchema('form')?->getState() ?? [];

        DB::transaction(function () use ($state): void {
            foreach (Settings::allowedKeys() as $key) {
                if (str_starts_with($key, 'url.')) continue;
                $value = array_key_exists($key, $state) ? $state[$key] : data_get($state, $key, '');
                $validated = Settings::validate(['key' => $key, 'value' => (string) $value]);
                $row = Setting::query()->where('key', $key)->first();
                if (! $row) {
                    Setting::query()->create([...$validated, 'version' => 1]);
                    $this->versions[$key] = 1;
                    continue;
                }
                $updated = Settings::update($key, $validated['value'], $this->versions[$key] ?? (int) $row->version);
                $this->versions[$key] = (int) $updated->version;
            }
        });

        $this->hasUnsavedChanges = false;

        Notification::make()->title('Đã lưu cài đặt')->success()->send();
    }

    public function updatedData(): void
    {
        $this->hasUnsavedChanges = true;
    }

    public function resetUnsavedChanges(): void
    {
        abort_unless(Gate::allows('update', Setting::query()->first() ?? new Setting), 403);
        $formState = [];
        foreach (Settings::exportSafe() as $key => $value) data_set($formState, $key, $value);
        $this->getSchema('form')?->fill($formState);
        $this->hasUnsavedChanges = false;
        Notification::make()->title('Đã bỏ thay đổi chưa lưu')->success()->send();
    }

    private function brandingPreview(string $mode): HtmlString
    {
        // Branding previews live inside a nested Section state container.
        // Read directly from the page state so nested Get paths cannot drift.
        $name = trim((string) data_get($this->data, 'site.name')) ?: 'Universal CMS';
        $logoId = $mode === 'dark' ? (data_get($this->data, 'site.logo_dark_media_id') ?: data_get($this->data, 'site.logo_media_id')) : data_get($this->data, 'site.logo_media_id');
        $faviconId = data_get($this->data, 'site.favicon_media_id');
        $logo = $this->brandingImageUrl($logoId);
        $favicon = $this->brandingImageUrl($faviconId) ?? asset('favicon.svg');

        if ($mode === 'favicon') {
            return new HtmlString('<div class="ucms-brand-preview ucms-brand-preview--browser"><div class="ucms-browser-chrome"><span></span><span></span><span></span></div><div class="ucms-browser-tab"><img src="'.e($favicon).'" alt=""><span>'.e($name).'</span><b aria-hidden="true">×</b></div><small>Thẻ trình duyệt · favicon</small></div>');
        }

        $class = $mode === 'dark' ? 'ucms-brand-preview--dark' : 'ucms-brand-preview--light';
        $mark = $logo ? '<img src="'.e($logo).'" alt="'.e($name).'">' : '<strong>'.e($name).'</strong>';
        $modeLabel = $mode === 'dark' ? 'Chế độ nền tối · đầu trang' : 'Chế độ nền sáng · đầu trang';

        return new HtmlString('<div class="ucms-brand-preview '.$class.'"><div class="ucms-preview-header">'.$mark.'<nav aria-hidden="true"><span>Giới thiệu</span><span>Dịch vụ</span><span>Liên hệ</span></nav><i aria-hidden="true"></i></div><small>'.$modeLabel.'</small></div>');
    }

    private function brandingImageUrl(mixed $id): ?string
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (! $id || $id < 1) return null;
        $media = Media::query()->whereKey($id)->where('is_private', false)->where('status', 'active')->first();
        if (! $media || ! isset(ImageUploadSecurity::EXTENSIONS[$media->mime])) return null;
        $url = app(MediaUrl::class)->url((int) $media->id);

        return $url ? $url.(str_contains($url, '?') ? '&' : '?').'v='.$media->version : null;
    }

    public function previewUrlMigration(): void
    {
        abort_unless(Gate::allows('update', Setting::query()->first() ?? new Setting), 403);
        $plan = app(UrlPatternMigration::class)->dryRun($this->urlPatternState());
        $message = count($plan['changes']).' URL được rà soát; '.count($plan['collisions']).' va chạm.';
        Notification::make()->title('Kết quả kiểm tra URL')->body($message.($plan['collisions'] ? ' '.implode('; ', $plan['collisions']) : ''))->color($plan['collisions'] ? 'danger' : 'success')->send();
    }

    public function applyUrlMigration(): void
    {
        abort_unless(Gate::allows('update', Setting::query()->first() ?? new Setting), 403);
        $plan = app(UrlPatternMigration::class)->apply($this->urlPatternState());
        if ($plan['collisions']) {
            Notification::make()->title('Không áp dụng URL')->body(implode('; ', $plan['collisions']))->danger()->send();
            return;
        }
        Notification::make()->title('Đã áp dụng canonical URL')->body(count($plan['changes']).' URL đã cập nhật; URL cũ chuyển hướng 301.')->success()->send();
    }

    /** @return array<string,string> */
    private function urlPatternState(): array
    {
        $state = $this->getSchema('form')?->getState() ?? [];
        $patterns = [];
        foreach (['url.product','url.post','url.page','url.post_archive','url.product_archive','url.post_category','url.product_category','url.tag','url.page_hierarchical','url.taxonomy_hierarchical'] as $key) {
            $patterns[$key] = (string) data_get($state, $key, Settings::get($key, Settings::defaults()[$key]));
        }
        return $patterns;
    }
}
