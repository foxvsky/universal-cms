<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CmsFormResource;
use App\Filament\Resources\CmsLeadResource;
use App\Filament\Resources\MediaResource;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\PostResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\SettingResource;
use App\Models\Content;
use App\Models\CmsForm;
use App\Models\CmsLead;
use App\Models\Media;
use App\Models\Setting;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

class AdminQuickActions extends Widget
{
    protected static ?bool $isLazyLoaded = false;

    protected string $view = 'filament.widgets.admin-quick-actions';

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return collect([Content::class, Media::class, CmsForm::class, CmsLead::class, Setting::class])
            ->contains(fn (string $model): bool => Gate::allows('viewAny', $model));
    }

    protected function getViewData(): array
    {
        $groups = [
            [
                'heading' => 'Biên tập',
                'items' => [
                    $this->action('Tạo trang', 'Bắt đầu một trang mới', PageResource::getUrl('create'), 'heroicon-o-document-plus', Gate::allows('create', Content::class)),
                    $this->action('Viết bài', 'Soạn nội dung blog', PostResource::getUrl('create'), 'heroicon-o-pencil-square', Gate::allows('create', Content::class)),
                    $this->action('Thêm sản phẩm', 'Tạo mục trong catalog', ProductResource::getUrl('create'), 'heroicon-o-shopping-bag', Gate::allows('create', Content::class)),
                    $this->action('SEO và URL', 'Tiêu đề, đường dẫn, lập chỉ mục', PageResource::getUrl('index'), 'heroicon-o-magnifying-glass', Gate::allows('viewAny', Content::class)),
                ],
            ],
            [
                'heading' => 'Thư viện',
                'items' => [
                    $this->action('Mở thư viện media', 'Tải lên, sắp xếp, chọn ảnh', MediaResource::getUrl('index'), 'heroicon-o-photo', Gate::allows('viewAny', Media::class)),
                ],
            ],
            [
                'heading' => 'Khách hàng',
                'items' => [
                    $this->action('Quản lý biểu mẫu', 'Cấu hình form liên hệ', CmsFormResource::getUrl('index'), 'heroicon-o-clipboard-document-list', Gate::allows('viewAny', CmsForm::class)),
                    $this->action('Xử lý khách hàng tiềm năng', 'Cập nhật trạng thái lead', CmsLeadResource::getUrl('index'), 'heroicon-o-inbox', Gate::allows('viewAny', CmsLead::class)),
                ],
            ],
            [
                'heading' => 'Cấu hình',
                'items' => [
                    $this->action('Cài đặt website', 'Thông tin, URL, media, giao diện', \App\Filament\Pages\ManageSettings::getUrl(), 'heroicon-o-adjustments-horizontal', Gate::allows('viewAny', Setting::class)),
                ],
            ],
        ];

        return [
            'groups' => array_values(array_filter(array_map(function (array $group): ?array {
                $group['items'] = array_values(array_filter($group['items']));

                return $group['items'] === [] ? null : $group;
            }, $groups))),
        ];
    }

    private function action(string $label, string $description, string $url, string $icon, bool $allowed): ?array
    {
        return $allowed ? compact('label', 'description', 'url', 'icon') : null;
    }
}
