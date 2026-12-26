<?php
namespace App\Cms\Core;
use App\Models\Setting;
final class Settings {
    public static function get(string $key, mixed $default=null): mixed {
        return Setting::query()->where('key',$key)->first()?->value ?? $default;
    }
    public static function validate(array $data): array {
        $allowed=['site.name','site.description','site.hotline','site.footer','url.product','url.post','url.page','media.cdn_url','theme.primary','theme.secondary','theme.radius'];
        $key=$data['key']??'';$value=(string)($data['value']??'');
        if(!in_array($key,$allowed,true)||strlen($value)>1000)throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'Invalid setting.']);
        if(str_starts_with($key,'url.')){
            if(!str_contains($value,'{slug}'))throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'URL pattern requires {slug}.']);
            app(\App\Cms\Routing\UrlRegistry::class)->normalize(str_replace('{slug}','example-slug',$value));
        }
        if(in_array($key,['theme.primary','theme.secondary'],true)&&!preg_match('/^#[0-9a-fA-F]{6}$/D',$value))throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'Màu HEX 6 ký tự.']);
        if($key==='theme.radius'&&(!ctype_digit($value)||(int)$value>32))throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'Radius 0-32.']);
        if($key==='media.cdn_url'&&$value!==''&&!\App\Cms\Core\Security\UrlSafety::cdnBase($value))throw \Illuminate\Validation\ValidationException::withMessages(['value'=>'HTTPS CDN URL required.']);
        return ['key'=>$key,'value'=>$value];
    }
    public static function publicText(string $key): string {
        if (!in_array($key,['site.name','site.description','site.hotline','site.footer'],true)) return '';
        return (string)self::get($key,'');
    }
    public static function defaults(): array {
        return ['site.name'=>'Universal CMS','site.description'=>'','site.footer'=>'Universal CMS','site.hotline'=>'','url.product'=>'/san-pham/{slug}','url.post'=>'/tin-tuc/{slug}','url.page'=>'/{slug}','media.cdn_url'=>''];
    }
    public static function update(string $key, string $value, ?int $expectedVersion=null): Setting {
        $row=Setting::query()->where('key',$key)->firstOrFail();
        $current=(int)($row->version??0);
        if($expectedVersion!==null&&$expectedVersion!==$current){
            throw new \Symfony\Component\HttpKernel\Exception\HttpException(409,'Bản cập nhật đã thay đổi.');
        }
        $row->value=$value;$row->version=$current+1;$row->save();
        return $row;
    }
    public static function reset(string $key): void {
        $default=self::defaults()[$key]??null;
        if($default===null)throw new \RuntimeException('Unknown setting: '.$key);
        $row=Setting::query()->where('key',$key)->first();
        if($row)$row->update(['value'=>$default]);
    }
}
