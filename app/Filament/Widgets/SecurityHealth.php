<?php
namespace App\Filament\Widgets;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
class SecurityHealth extends StatsOverviewWidget {
    public static function canView():bool {
        return (bool)(auth()->user()?->active && auth()->user()?->role==='super_admin');
    }
    protected function getStats():array {
        abort_unless(static::canView(),403);
        return [
            Stat::make('MFA bắt buộc',config('security.require_mfa')?'Có':'Không'),
            Stat::make('Tài khoản hoạt động chưa bật MFA',User::where('active',true)->whereNull('app_authentication_secret')->count()),
            Stat::make('Upload từ chối (24h)',DB::table('cms_audit')->where('action','security.upload_rejected')->where('created_at','>=',now()->subDay())->count()),
            Stat::make('CSP',config('security.csp_mode'))->description('Admin luôn report-only; chưa chứng nhận bảo mật'),
        ];
    }
}
