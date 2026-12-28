<?php
namespace App\Cms\Core;
use App\Models\Setting;
final class Settings {
    public static function isCanonicalRouteKey(string $key): bool
    {
        return in_array($key,['url.product','url.post','url.page','url.post_archive','url.product_archive','url.post_category','url.product_category','url.tag','url.page_hierarchical','url.taxonomy_hierarchical'],true);
    }
    public static function get(string $key, mixed $default=null): mixed {
        return Setting::query()->where('key',$key)->first()?->value ?? $default;
    }
    /** @return string[] */
    public static function allowedKeys(): array
    {
        return ['site.name','site.description','site.hotline','site.footer','site.cta_label','site.cta_path','site.home.eyebrow','site.logo_media_id','site.logo_dark_media_id','site.favicon_media_id','url.product','url.post','url.page','url.post_archive','url.product_archive','url.post_category','url.product_category','url.tag','url.page_hierarchical','url.taxonomy_hierarchical','seo.index_tags','media.cdn_url','theme.primary','theme.secondary','theme.radius'];
    }

    public static function validate(array $data): array {
        $allowed=self::allowedKeys();
        $key=$data['key']??'';$value=(string)($data['value']??'');
        if(!in_array($key,$allowed,true)||strlen($value)>1000)throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'Invalid setting.']);
        if(str_starts_with($key,'url.') && in_array($key, ['url.product','url.post','url.page','url.post_archive','url.product_archive','url.post_category','url.product_category','url.tag'], true)){
            app(\App\Cms\Routing\UrlRegistry::class)->validatePattern(substr($key, 4), $value);
        }
        if(in_array($key,['url.page_hierarchical','url.taxonomy_hierarchical','seo.index_tags'],true) && !in_array($value,['0','1'],true)){
            throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'Giá trị chỉ nhận 0 hoặc 1.']);
        }
        if(in_array($key,['theme.primary','theme.secondary'],true)&&!preg_match('/^#[0-9a-fA-F]{6}$/D',$value))throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'Màu HEX 6 ký tự.']);
        if($key==='theme.radius'&&(!ctype_digit($value)||(int)$value>32))throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'Radius 0-32.']);
        if($key==='media.cdn_url'&&$value!==''&&!\App\Cms\Core\Security\UrlSafety::cdnBase($value))throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'HTTPS CDN URL required.']);
        if(in_array($key,['site.logo_media_id','site.logo_dark_media_id','site.favicon_media_id'],true)&&$value!==''){
            $media=\App\Models\Media::query()->whereKey($value)->where('is_private',false)->where('status','active')->first();
            if(!$media||!isset(\App\Cms\Core\Security\ImageUploadSecurity::EXTENSIONS[$media->mime]))throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'Chỉ được chọn ảnh công khai, hợp lệ từ Thư viện media.']);
            $value=(string)$media->id;
        }
        if($key==='site.cta_path'&&$value!==''&&!\App\Cms\Core\Security\UrlSafety::localPath($value))throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'CTA chỉ được dùng đường dẫn nội bộ an toàn.']);
        return ['key'=>$key,'value'=>$value];
    }
    public static function publicText(string $key): string {
        if (!in_array($key,['site.name','site.description','site.hotline','site.footer'],true)) return '';
        return (string)self::get($key,'');
    }
    public static function defaults(): array {
        return ['site.name'=>'Universal CMS','site.description'=>'','site.hotline'=>'','site.footer'=>'Universal CMS','site.cta_label'=>'','site.cta_path'=>'','site.home.eyebrow'=>'','site.logo_media_id'=>'','site.logo_dark_media_id'=>'','site.favicon_media_id'=>'','url.product'=>'/san-pham/{slug}','url.post'=>'/tin-tuc/{slug}','url.page'=>'/{slug}','url.post_archive'=>'/tin-tuc','url.product_archive'=>'/san-pham','url.post_category'=>'/chuyen-muc/{slug}','url.product_category'=>'/danh-muc-san-pham/{slug}','url.tag'=>'/tag/{slug}','url.page_hierarchical'=>'0','url.taxonomy_hierarchical'=>'0','seo.index_tags'=>'0','media.cdn_url'=>'','theme.primary'=>'#0f766e','theme.secondary'=>'#f59e0b','theme.radius'=>'16'];
    }
    public static function update(string $key, string $value, ?int $expectedVersion=null): Setting {
        if(self::isCanonicalRouteKey($key))throw \Illuminate\Validation\ValidationException::withMessages(['key'=>'Mẫu canonical chỉ được thay đổi qua dry-run và áp dụng URL.']);
        $row=Setting::query()->where('key',$key)->firstOrFail();
        $current=(int)($row->version??0);
        if($expectedVersion!==null&&$expectedVersion!==$current){
            throw new \Symfony\Component\HttpKernel\Exception\HttpException(409,'Bản cập nhật đã thay đổi.');
        }
        $row->value=$value;$row->version=$current+1;$row->save();
        return $row;
    }
    public static function reset(string $key): void {
        if(self::isCanonicalRouteKey($key))throw new \RuntimeException('Canonical route patterns require an explicit URL migration.');
        $default=self::defaults()[$key]??null;
        if($default===null)throw new \RuntimeException('Unknown setting: '.$key);
        $row=Setting::query()->where('key',$key)->first();
        if($row)$row->update(['value'=>$default]);
    }

    /** @return array<string,string> */
    public static function exportSafe(): array
    {
        $out = [];
        foreach (self::allowedKeys() as $key) {
            $out[$key] = (string) self::get($key, self::defaults()[$key] ?? '');
        }
        return $out;
    }

    /** @param array<string,mixed> $payload */
    public static function importSafe(array $payload): array
    {
        $unknown = array_diff(array_keys($payload), self::allowedKeys());
        if ($unknown !== []) {
            throw \Illuminate\Validation\ValidationException::withMessages(['settings' => 'Unknown keys: '.implode(',', array_values($unknown))]);
        }
        foreach($payload as $key=>$value){
            if(self::isCanonicalRouteKey((string)$key) && (string)$value!==(string)self::get((string)$key,self::defaults()[(string)$key]??''))
                throw \Illuminate\Validation\ValidationException::withMessages(['settings'=>'Canonical route patterns require an explicit URL migration.']);
        }
        $imported = [];
        foreach ($payload as $key => $value) {
            if (!is_scalar($value) && $value !== null) {
                throw \Illuminate\Validation\ValidationException::withMessages([(string)$key => 'Value must be scalar.']);
            }
            $validated = self::validate(['key' => (string) $key, 'value' => (string) ($value ?? '')]);
            Setting::updateOrCreate(['key' => $validated['key']], ['value' => $validated['value']]);
            $imported[] = $validated['key'];
        }
        return $imported;
    }
}
