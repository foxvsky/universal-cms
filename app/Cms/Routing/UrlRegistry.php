<?php
namespace App\Cms\Routing;
use App\Models\{Content,UrlRoute};
use App\Cms\Core\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class UrlRegistry {
    public function normalize(string $path): string {
        $path=trim($path);
        if ($path==='/' ) return '/';
        $path='/'.trim($path,'/');
        if (strlen($path)>240 || !preg_match('~^/[a-z0-9][a-z0-9_-]*(/[a-z0-9][a-z0-9_-]*)*$~D',$path)) throw ValidationException::withMessages(['custom_path'=>'URL phải là đường dẫn chữ thường, số, gạch ngang; không chứa query hoặc ký tự đặc biệt.']);
        if (in_array(explode('/',ltrim($path,'/'))[0],config('cms.reserved'),true)) throw ValidationException::withMessages(['custom_path'=>'URL dành riêng cho hệ thống.']);
        return $path;
    }
    public function canonicalPath(Content $content): string {
        if ($content->custom_path!==null && $content->custom_path!=='') { $path=$this->normalize($content->custom_path); if($content->locale==='en' && !str_starts_with($path,'/en/'))throw ValidationException::withMessages(['custom_path'=>'English URL must start /en/.']); if($content->locale!=='en' && ($path==='/en'||str_starts_with($path,'/en/')))throw ValidationException::withMessages(['custom_path'=>'/en reserved for English.']); return $path; }
        $pattern=(string)Settings::get('url.'.$content->type,app(\App\Cms\Content\TypeRegistry::class)->pattern($content->type));
        if (!str_contains($pattern,'{slug}') || preg_match('/\{(?!slug\})[^}]*\}/',$pattern)) throw ValidationException::withMessages(['slug'=>'Pattern chỉ hỗ trợ {slug} trong starter.']);
        $path=$this->normalize(($content->locale==='en'?'/en':'').'/'.ltrim(str_replace('{slug}',$content->slug,$pattern),'/'));if($content->locale!=='en'&&($path==='/en'||str_starts_with($path,'/en/')))throw ValidationException::withMessages(['slug'=>'/en reserved for English.']);return $path;
    }
    /** Called inside the publish transaction after locking the content row. */
    public function reserve(Content $content,string $path): void {
        $path=$this->normalize($path);
        $existing=UrlRoute::where('path',$path)->lockForUpdate()->first();
        if ($existing && $existing->content_id!==$content->id) throw ValidationException::withMessages(['custom_path'=>'URL đã được sử dụng.']);
        $route=$existing ?? UrlRoute::create(['path'=>$path,'content_id'=>$content->id,'canonical'=>false]);
        UrlRoute::where('content_id',$content->id)->update(['canonical'=>false]);
        $route->update(['canonical'=>true]);
        DB::table('canonical_urls')->updateOrInsert(['content_id'=>$content->id],['route_id'=>$route->id]);
    }
    public function pathFor(int $id): ?string {
        return DB::table('canonical_urls')->join('url_registry','route_id','=','url_registry.id')->where('canonical_urls.content_id',$id)->value('url_registry.path');
    }
}
