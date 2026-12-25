<?php
namespace App\Filament\Widgets;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\{DB,Cache};
class CmsHealth extends StatsOverviewWidget {
 public static function canView():bool{return auth()->user()?->allows('settings.read')??false;}
 protected function getStats():array{
    try{return [
        Stat::make('Nội dung xuất bản',\App\Models\PublishedContent::count()),
        Stat::make('Job chờ',DB::table('jobs')->count()),
        Stat::make('Job lỗi',DB::table('failed_jobs')->count()),
        Stat::make('Scheduler',Cache::get('cms.scheduler.heartbeat')?'Đang hoạt động':'Chưa có heartbeat'),
    ];}catch(\Throwable){return [Stat::make('Database','Không truy cập được')];}
 }
}
