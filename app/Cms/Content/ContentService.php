<?php
namespace App\Cms\Content;
use App\Models\{Content,ContentRevision,PublishedContent,User};
use App\Cms\Core\Audit;
use App\Cms\Routing\UrlRegistry;
use App\Cms\Rendering\HtmlSanitizer;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule,ValidationException};
use Illuminate\Database\QueryException;
final class ContentService {
    public function __construct(private UrlRegistry $urls,private HtmlSanitizer $sanitizer,private ContentDetails $details){}
    private function authorize(User $actor,string $ability): void {abort_unless($actor->allows($ability),403);}
    public function saveDraft(User $actor,string $type,array $data,?Content $record=null,?int $expectedVersion=null): Content {
        $this->authorize($actor,'content.write');
        abort_unless(app(TypeRegistry::class)->exists($type),404);
        $data['slug']=Str::slug(($data['slug']??'') ?: ($data['title']??''));
        if ($type!=='product') {unset($data['sku'],$data['price']);}
        $v=Validator::make($data,[
            'title'=>'required|string|max:250','slug'=>'required|string|max:180','custom_path'=>'nullable|string|max:240','excerpt'=>'nullable|string|max:1000',
            'body'=>'nullable|string|max:500000','featured_media_id'=>['nullable','integer',Rule::exists('media','id')->where('is_private',false)],'gallery'=>'nullable|array|max:30','gallery.*'=>['integer','distinct',Rule::exists('media','id')->where('is_private',false)],
            'hero_media_id'=>['nullable','integer',Rule::exists('media','id')->where('is_private',false)],'hero_mobile_media_id'=>['nullable','integer',Rule::exists('media','id')->where('is_private',false)],'related_ids'=>'nullable|array|max:24','related_ids.*'=>'integer|distinct|exists:contents,id','term_id'=>'nullable|exists:terms,id','sku'=>['nullable','string','max:100',Rule::unique('products','sku')->ignore($record?->id,'content_id')],'price'=>'nullable|numeric|min:0|max:999999999999999',
            'custom_fields'=>'nullable|array|max:100','blocks'=>'nullable|array|max:40','term_ids'=>'nullable|array|max:30','term_ids.*'=>'integer|distinct|exists:terms,id','locale'=>['nullable',Rule::in(['vi','en'])],'translation_group'=>'nullable|uuid','template_key'=>'nullable|exists:cms_templates,key','featured'=>'nullable|boolean','layout'=>['required',Rule::in(array_keys(config('cms.layouts')))],'seo_title'=>'nullable|string|max:250','seo_description'=>'nullable|string|max:1000','noindex'=>'nullable|boolean',
        ])->validate();
        $v['body']=$this->sanitizer->clean($v['body']??'');
        $v['custom_fields']=app(FieldEngine::class)->validate($type,$v['custom_fields']??[]);
        $v['blocks']=app(\App\Cms\Rendering\BlockEngine::class)->validate($v['blocks']??[]);
        $v['locale']=$v['locale']??$record?->locale??'vi';
        $v['translation_group']=$v['translation_group']??$record?->translation_group??(string)Str::uuid();
        $v['featured']=(bool)($v['featured']??$record?->featured??false);
        $v['noindex']=(bool)($v['noindex']??$record?->noindex??false);
        if(Content::where('translation_group',$v['translation_group'])->where('locale',$v['locale'])->when($record,fn($q)=>$q->where('id','!=',$record->id))->exists())throw ValidationException::withMessages(['locale'=>'Nhóm dịch đã có ngôn ngữ này.']);
        if(!empty($v['translation_group']) && ($peer=Content::where('translation_group',$v['translation_group'])->first()) && $peer->type!==$type)throw ValidationException::withMessages(['translation_group'=>'Nhóm dịch phải cùng loại nội dung.']);
        if (!empty($v['custom_path'])) $v['custom_path']=$this->urls->normalize($v['custom_path']);
        if ($type!=='product') {$v['sku']=null;$v['price']=null;}
        return DB::transaction(function() use ($actor,$type,$v,$record,$expectedVersion){
            $content=$record ? Content::lockForUpdate()->findOrFail($record->id) : new Content(['uuid'=>(string)Str::uuid(),'type'=>$type]);
            if ($record && ($content->type!==$type || $content->lock_version!==$expectedVersion)) throw ValidationException::withMessages(['title'=>'Bản nháp đã thay đổi. Hãy tải lại trang.']);
            $content->fill(\Illuminate\Support\Arr::except($v,ContentDetails::FIELDS));$content->workflow='draft';$content->schedule_at=null;$content->scheduled_revision_id=null;$content->scheduled_by=null;$content->lock_version=($content->lock_version??0)+1;$content->save();
            $this->details->write($content,$v,$record===null);
            ContentRevision::create(['content_id'=>$content->id,'revision_no'=>$content->lock_version,'snapshot'=>$this->snapshot($content),'actor_id'=>$actor->id]);
            Audit::record('draft.saved','content',$content->id,$actor->id);
            return $content;
        });
    }
    private function snapshot(Content $c): array {
        return $c->only(['title','slug','custom_path','featured_media_id','gallery','related_ids','term_id','featured','seo_title','seo_description','noindex','term_ids','locale','translation_group']) + $this->details->read($c);
    }
    public function publish(User $actor,Content $record,?int $scheduledRevision=null): void {
        $this->authorize($actor,'content.publish');
        try {
            DB::transaction(function() use ($record,$actor,$scheduledRevision){
                $c=Content::lockForUpdate()->findOrFail($record->id);
                $revision=ContentRevision::where('content_id',$c->id)->where('revision_no',$c->lock_version)->firstOrFail();
                if($scheduledRevision!==null && ($c->scheduled_revision_id!==$scheduledRevision || $revision->id!==$scheduledRevision || !$c->schedule_at || $c->schedule_at->isFuture()))return;
                abort_unless(app(TypeRegistry::class)->exists($c->type),422);
                // Publication always uses the saved revision, never the live draft tables.
                $this->details->relation($c)->firstOrFail();
                $snapshot=$revision->snapshot;
                $snapshot['custom_fields']=app(FieldEngine::class)->publicValues($c->type,app(FieldEngine::class)->validate($c->type,$snapshot['custom_fields']??[]));
                $snapshot['template_blocks']=($template=\App\Models\CmsTemplate::where('key',$snapshot['template_key']??'')->first())?app(\App\Cms\Rendering\BlockEngine::class)->validate($template->blocks??[]):[];
                $this->urls->reserve($c,$this->urls->canonicalPath($c));
                $published=PublishedContent::updateOrCreate(['content_id'=>$c->id],['revision_id'=>$revision->id,'type'=>$c->type,'title'=>$c->title,'term_id'=>$c->term_id,'price'=>$c->type==='product'?($snapshot['price']??null):null,'featured'=>$c->featured,'snapshot'=>$snapshot,'locale'=>$c->locale,'translation_group'=>$c->translation_group,'published_at'=>now()]);
                app(FieldEngine::class)->project($published,$snapshot['custom_fields']);
                DB::table('published_term_links')->where('published_content_id',$published->id)->delete();
                foreach(array_unique(array_filter(array_merge($snapshot['term_ids']??[],[$c->term_id]))) as $term)DB::table('published_term_links')->insert(['published_content_id'=>$published->id,'term_id'=>$term]);
                $c->update(['published_revision_id'=>$revision->id,'published_at'=>now(),'workflow'=>'published','schedule_at'=>null,'scheduled_revision_id'=>null,'scheduled_by'=>null]);
                Audit::record('published','content',$c->id,$actor->id);
            });
        } catch(QueryException $e) {
            if (in_array((string)$e->getCode(),['23000','23505'],true)) throw ValidationException::withMessages(['custom_path'=>'Xung đột dữ liệu/URL khi xuất bản.']);
            throw $e;
        }
    }
    public function unpublish(User $actor,Content $record): void {
        $this->authorize($actor,'content.publish');
        DB::transaction(function()use($record,$actor){$c=Content::lockForUpdate()->findOrFail($record->id);PublishedContent::where('content_id',$c->id)->delete();$c->update(['published_revision_id'=>null,'published_at'=>null,'workflow'=>'draft','schedule_at'=>null,'scheduled_revision_id'=>null,'scheduled_by'=>null]);Audit::record('unpublished','content',$c->id,$actor->id);});
    }
    public function submit(User $actor,Content $record):void {
        $this->authorize($actor,'content.write');DB::transaction(function()use($actor,$record){
            $c=Content::lockForUpdate()->findOrFail($record->id);$c->update(['workflow'=>'review','schedule_at'=>null,'scheduled_revision_id'=>null,'scheduled_by'=>null]);Audit::record('submitted','content',$c->id,$actor->id);
        });
    }
    public function schedule(User $actor,Content $record,string $date):void {
        $this->authorize($actor,'content.publish');$at=\Carbon\Carbon::parse($date,config('app.timezone'));
        if(!$at->isFuture())throw ValidationException::withMessages(['date'=>'Chọn thời gian tương lai.']);
        DB::transaction(function()use($actor,$record,$at){$c=Content::lockForUpdate()->findOrFail($record->id);
            $revision=$c->revisions()->where('revision_no',$c->lock_version)->firstOrFail();
            $c->update(['workflow'=>'scheduled','schedule_at'=>$at,'scheduled_revision_id'=>$revision->id,'scheduled_by'=>$actor->id]);Audit::record('scheduled','content',$c->id,$actor->id);
        });
    }
    public function restore(User $actor,Content $record,int $revisionId):Content {
        $this->authorize($actor,'content.write');$revision=$record->revisions()->findOrFail($revisionId);
        return $this->saveDraft($actor,$record->type,$revision->snapshot,$record,(int)$record->lock_version);
    }
}
