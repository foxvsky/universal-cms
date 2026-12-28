<?php
use App\Models\{User,Setting,Media,MediaPreset,Menu};
use App\Jobs\GenerateThumbnail;
use Illuminate\Support\Facades\{Artisan,DB,Hash};
use Illuminate\Support\Facades\Validator;
Artisan::command('cms:core:manifest {--core-version=} {--commit=}', function () {
    try {
        $manifest = app(\App\Cms\Core\CoreManifest::class)->generate($this->option('core-version') ?: null, $this->option('commit') ?: null);
        $this->info('Core manifest generated: '.count($manifest['checksums']).' files.');
        return 0;
    } catch (\Throwable $error) {
        $this->error($error->getMessage());
        return 1;
    }
})->purpose('Generate the protected core checksum manifest in local or testing mode');
Artisan::command('cms:core:verify', function () {
    $result = app(\App\Cms\Core\CoreManifest::class)->verify();
    foreach ($result['errors'] as $error) $this->error($error);
    foreach (['modified', 'missing', 'unexpected'] as $kind) {
        foreach ($result[$kind] as $path) $this->line($kind.': '.$path);
    }
    if ($result['errors'] || $result['modified'] || $result['missing'] || $result['unexpected']) return 1;
    $this->info('Core manifest verified; no protected path drift.');
    return 0;
})->purpose('Verify protected core files against core-manifest.json without changing files');
Artisan::command('cms:install',function(){
    if(User::exists()){$this->error('Đã có tài khoản. Không thể khởi tạo lại.');return 1;}
    $name=$this->ask('Tên quản trị viên');$email=$this->ask('Email');$password=$this->secret('Mật khẩu tối thiểu 12 ký tự');$confirm=$this->secret('Xác nhận mật khẩu');
    $validated=Validator::make(compact('name','email','password'),['name'=>'required|max:120','email'=>'required|email|max:190','password'=>'required|string|min:12'])->validate();
    if($password!==$confirm){$this->error('Mật khẩu không khớp.');return 1;}
    DB::transaction(function()use($validated){
        // Single installer process; operator must not run concurrent installations.
        if(User::exists())throw new RuntimeException('Already installed');
        User::create($validated+['role'=>'super_admin','active'=>true]);
        foreach(\App\Cms\Core\Settings::defaults() as $key=>$value) Setting::firstOrCreate(['key'=>$key],['value'=>$value]);
        foreach(config('cms.presets') as $key=>[$width,$height]) MediaPreset::firstOrCreate(['key'=>$key],['width'=>$width,'height'=>$height,'mode'=>'cover','quality'=>85]);
        Menu::firstOrCreate(['key'=>'primary'],['name'=>'Menu chính','items'=>[['label'=>'Trang chủ','path'=>'/'],['label'=>'Tìm kiếm','path'=>'/search']]]);
    });
    $this->info('Đã tạo Super Admin. Đăng nhập tại /admin');return 0;
})->purpose('Initialize a fresh CMS with interactive administrator credentials');
Artisan::command('cms:doctor',function(){
    $this->line('CMS '.config('cms.version','unknown'));
    $this->line('PHP '.PHP_VERSION);$this->line('Laravel '.app()->version());
    foreach(['pdo_mysql','gd','intl','mbstring','dom','fileinfo','openssl'] as $ext)$this->line($ext.': '.(extension_loaded($ext)?'OK':'MISSING'));
    try{DB::connection()->getPdo();$this->info('Database reachable');}catch(Throwable $e){$this->error('Database unavailable');return 1;}
    $modules=\App\Cms\Core\ModuleManifest::definitions();
    $enabled=collect($modules)->filter(fn($m)=>($m['enabled']??true)!==false)->count();
    $this->line('Modules: '.$enabled.'/'.count($modules).' enabled');
    $this->line('Media disk: '.config('cms.media_disk'));$this->line('Queue: '.config('queue.default'));return 0;
});
Artisan::command('cms:media:regenerate {--preset=}', function(){
    $query=MediaPreset::query();if($key=$this->option('preset'))$query->where('key',$key);
    $presets=$query->get();if($presets->isEmpty()){$this->error('Không có preset phù hợp');return 1;}
    Media::chunkById(100,function($items)use($presets){foreach($items as $m)foreach($presets as $p)GenerateThumbnail::dispatch($m->id,$p->id);});
    $this->info('Đã đưa job vào queue. Chạy queue worker.');return 0;
});

Artisan::command('cms:publish-due',function(){
    $errors=0;
    \App\Models\Content::whereNotNull('schedule_at')->where('schedule_at','<=',now())->chunkById(50,function($records)use(&$errors){
        foreach($records as $record){
            $actor=User::find($record->scheduled_by);
            if(!$actor||!$actor->allows('content.publish')){ $this->warn('Publication authorization missing: '.$record->id);$errors++;continue;}
            try{app(\App\Cms\Content\ContentService::class)->publish($actor,$record,(int)$record->scheduled_revision_id);}
            catch(\Throwable){$this->error('Publication failed: '.$record->id);$errors++;}
        }
    });
    \App\Models\Content::whereNotNull('unpublish_at')->where('unpublish_at','<=',now())->chunkById(50,function($records)use(&$errors){
        foreach($records as $record){
            $actor=User::find($record->scheduled_by);
            if(!$actor||!$actor->allows('content.publish')){ $this->warn('Unpublish authorization missing: '.$record->id);$errors++;continue;}
            try{app(\App\Cms\Content\ContentService::class)->executeScheduledUnpublish($actor,$record);}
            catch(\Throwable){$this->error('Scheduled unpublish failed: '.$record->id);$errors++;}
        }
    });
    return $errors?1:0;
});
Artisan::command('cms:privacy:purge {--apply}',function(){
    $query=\App\Models\CmsLead::where('expires_at','<=',now());$count=$query->count();
    $this->info("Expired leads: {$count}");if($this->option('apply')){$query->delete();$this->info('Expired records removed. Backups retain data until their separate retention date.');}
    return 0;
});
Artisan::command('cms:seo:audit',function(){
    $bad=0;
    \App\Models\PublishedContent::chunkById(100,function($records)use(&$bad){
        foreach($records as $record){$path=app(\App\Cms\Routing\UrlRegistry::class)->pathFor($record->content_id);$s=$record->snapshot;
            if(!$path||empty($s['seo_title'])||empty($s['seo_description'])){$this->warn('Check SEO: '.$record->content_id.' ('.($path??'missing canonical').')');$bad++;}
        }
    });$this->info("SEO warnings: {$bad}");return 0;
});
Artisan::command('cms:health',function(){
    try{DB::connection()->getPdo();$this->info('DB: OK');}catch(\Throwable){$this->error('DB: FAIL');return 1;}
    $this->line('PHP: '.PHP_VERSION);$this->line('Queue jobs: '.DB::table('jobs')->count());$this->line('Failed jobs: '.DB::table('failed_jobs')->count());
    $this->line('Scheduler last heartbeat: '.(\Illuminate\Support\Facades\Cache::get('cms.scheduler.heartbeat')??'UNKNOWN'));
    $this->line('Local free bytes: '.disk_free_space(storage_path()));return 0;
});
Artisan::command('cms:content:export {file}',function(){
    app(\App\Cms\Operations\ContentTransfer::class)->export($this->argument('file'));
    $this->info('Public portable subset exported; no private fields/media binary/lead data.');
});
Artisan::command('cms:content:import {file} {--actor=} {--apply}',function(){
    $actor=User::findOrFail($this->option('actor'));abort_unless($actor->allows('content.write'),403);
    $result=app(\App\Cms\Operations\ContentTransfer::class)->import($this->argument('file'),$actor,(bool)$this->option('apply'));
    $this->info(($this->option('apply')?'Imported drafts: ':'Dry-run rolled back: ').$result);
});
Artisan::command('cms:backup {--confirm}',function(){
    if(!$this->option('confirm')){$this->warn('Backup can contain encrypted personal data and private media. Run with --confirm on authorized host.');return 1;}
    $path=app(\App\Cms\Operations\BackupService::class)->create();$this->info('Backup created in private storage: '.$path);return 0;
});
Artisan::command('cms:backup:verify {name}',function(){
    app(\App\Cms\Operations\BackupService::class)->verify($this->argument('name'));$this->info('Backup file checksums verified. Restore rehearsal still required.');return 0;
});
\Illuminate\Support\Facades\Schedule::command('cms:publish-due')->everyMinute()->withoutOverlapping();
Artisan::command('cms:make {type} {name}',function(string $type,string $name){
 $types=['module','theme','widget','shortcode','field'];
 if(!in_array($type,$types,true)){$this->error('Invalid type. Use: '.implode(', ',$types));return 1;}
 $dir=storage_path('app/scaffolds/'.$type);
 if(!is_dir($dir))mkdir($dir,0755,true);
 $file=$dir.'/'.$name.'.php';
 if(file_exists($file)){$this->error('File exists.');return 1;}
 $class=str_replace('-','',$name);
 file_put_contents($file,"<?php
// Scaffolded {$type} {$name}.
class {$class} {
}
");
 $this->info('Created '.$file);return 0;
})->purpose('Scaffold a developer CLI artifact');
Artisan::command('cms:outbox:work',function(){
 $done=app(\App\Cms\Core\Outbox::class)->work();$this->info('Dispatched '.$done.' outbox entries.');return 0;
})->purpose('Process pending outbox events');
\Illuminate\Support\Facades\Schedule::command('cms:privacy:purge --apply')->daily()->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::call(fn()=>\Illuminate\Support\Facades\Cache::put('cms.scheduler.heartbeat',now()->toIso8601String(),600))->name('cms-heartbeat')->everyMinute();

Artisan::command('cms:hybrid:audit', function () {
    $report = app(\App\Cms\Content\HybridAudit::class)->report();
    $failed = false;
    $rows = [];
    foreach ($report as $table => $counts) {
        $rows[] = [$table, $counts['expected'], $counts['actual'], $counts['missing'], $counts['unexpected']];
        $failed = $failed || $counts['missing'] > 0 || $counts['unexpected'] > 0;
    }
    $this->table(['Table', 'Expected', 'Actual', 'Missing', 'Unexpected'], $rows);
    if ($failed) {
        $this->error('Hybrid integrity check failed. Stop writes; investigate before cutover.');
        return 1;
    }
    $this->info('Hybrid membership integrity OK (not a full data comparison).');
    return 0;
})->purpose('Check exactly one correct detail table per content identity');

Artisan::command('cms:security:check', function () {
    $production = app()->environment('production');
    $checks = [
        'APP_KEY configured' => filled(config('app.key')),
        'Debug off' => !config('app.debug'),
        'HTTPS in production' => !$production || parse_url(config('app.url'),PHP_URL_SCHEME)==='https',
        'Secure session in production' => !$production || config('session.secure'),
        'Session HttpOnly' => config('session.http_only'),
        'MFA required in production' => !$production || config('security.require_mfa'),
        'Shared cache in production' => !$production || in_array(config('cache.default'),['database','redis'],true),
        'Local storage outside public' => !str_starts_with((string)config('filesystems.disks.local.root'),public_path()),
        'EXIF support' => extension_loaded('exif'),
        'GD support' => extension_loaded('gd'),
    ];
    $failed = false;
    foreach($checks as $label=>$pass){$this->line(($pass?'PASS ':'FAIL ').$label);$failed=$failed||!$pass;}
    $this->warn('Configuration checks only; does not verify Apache, AWS, CSP compatibility, malware or penetration testing.');
    return $failed?1:0;
})->purpose('Check security configuration without printing credentials');

Artisan::command('cms:settings:export {--file=}', function () {
    $data = \App\Cms\Core\Settings::exportSafe();
    $json = json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $file = $this->option('file');
    if ($file) {
        \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($file));
        \Illuminate\Support\Facades\File::put($file, $json);
        $this->info('Exported settings to '.$file);
    } else {
        $this->line($json);
    }
    return 0;
})->purpose('Export safe allowlisted CMS settings (no secrets)');

Artisan::command('cms:settings:import {file} {--dry-run}', function (string $file) {
    if (!is_file($file)) { $this->error('File not found: '.$file); return 1; }
    $payload = json_decode((string) file_get_contents($file), true);
    if (!is_array($payload)) { $this->error('Invalid JSON object.'); return 1; }
    $unknown = array_diff(array_keys($payload), \App\Cms\Core\Settings::allowedKeys());
    if ($unknown !== []) { $this->error('Unknown keys: '.implode(',', $unknown)); return 1; }
    if ($this->option('dry-run')) {
        $this->line(json_encode(['mode'=>'dry-run','keys'=>array_keys($payload)], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
        return 0;
    }
    $imported = \App\Cms\Core\Settings::importSafe($payload);
    $this->info('Imported settings: '.implode(',', $imported));
    return 0;
})->purpose('Import safe allowlisted CMS settings (validates; no secrets)');

Artisan::command('cms:demo:solar {action=install} {--apply} {--dry-run} {--apply-brand} {--replace} {--force} {--recover}', function (string $action) {
    $allowed = ['install','cleanup','recover'];
    if(!in_array($action,$allowed,true)){ $this->error('Action phải là install, cleanup hoặc recover'); return 1; }
    if(!app()->environment(['local','testing']) && !$this->option('force')){
        $this->error('Chỉ chạy ở local/testing. Dùng --force nếu bạn hiểu rõ môi trường.');
        return 1;
    }
    $apply = (bool)$this->option('apply');
    $svc = app(\App\Cms\Demo\SolarDemoSeeder::class);
    $manifest = storage_path('app/demo/solar-demo-manifest.json');
    if($action==='install' && $this->option('replace') && file_exists($manifest)){
        $svc->cleanup(true);
        $this->info('Đã cleanup manifest cũ.');
    }
    if($action==='recover'){
        $result = $svc->recoverManifest();
        $this->line(json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
        return 0;
    }
    if($action==='cleanup' && $this->option('recover') && !file_exists($manifest)){
        $svc->recoverManifest();
        $this->info('Đã recover manifest từ marker Solar demo.');
    }
    $result = $action==='install'
        ? $svc->install($apply, (bool)$this->option('apply-brand'))
        : $svc->cleanup($apply);
    $this->line(json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    if(!$apply) $this->warn('Dry-run: không ghi DB. Thêm --apply để thực thi.');
    return 0;
})->purpose('Create/remove Solar demo fixture safely (manifest-based)');

Artisan::command('cms:security:prune-staged {--apply}', function () {
    $disk=\Illuminate\Support\Facades\Storage::disk('local');
    $count=0;
    foreach($disk->allFiles('staged') as $path){
        if(!preg_match('~^staged/[0-9]+/[a-zA-Z0-9_-]{1,120}\.(jpg|jpeg|png|webp)$~Di',$path))continue;
        $file=$disk->path($path);
        if(is_link($file)||realpath($file)!==realpath($disk->path('')).DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$path))continue;
        if($disk->lastModified($path)>=now()->subDay()->timestamp)continue;
        if($this->option('apply'))$disk->delete($path);
        $count++;
    }
    $this->info(($this->option('apply')?'Removed: ':'Dry run stale staging files: ').$count);
    return 0;
})->purpose('Inspect or delete expired staging images; never touches media objects');
