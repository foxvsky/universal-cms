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
    private function wouldCreatePageCycle(?int $pageContentId, int $parentContentId): bool
    {
        if ($pageContentId !== null && $parentContentId === $pageContentId) return true;
        $seen = $pageContentId !== null ? [$pageContentId] : [];
        $cursor = $parentContentId;
        while ($cursor !== null) {
            $cid = (int) $cursor;
            if (in_array($cid, $seen, true)) return true;
            $seen[] = $cid;
            $cursor = DB::table('pages')->where('content_id', $cid)->value('parent_id');
            $cursor = $cursor !== null ? (int) $cursor : null;
        }
        return false;
    }

    public function saveDraft(User $actor,string $type,array $data,?Content $record=null,?int $expectedVersion=null): Content {
        $this->authorize($actor,'content.write');
        abort_unless(app(TypeRegistry::class)->exists($type),404);
        $data['slug']=Str::slug(($data['slug']??'') ?: ($data['title']??''));
        if ($type!=='product') {unset($data['sku'],$data['price'],$data['sale_price'],$data['currency']);}
        if ($type!=='page') {unset($data['parent_id']);}
        $v=Validator::make($data,[
            'title'=>'required|string|max:250','slug'=>'required|string|max:180','custom_path'=>'nullable|string|max:240','excerpt'=>'nullable|string|max:1000',
            'body'=>'nullable|string|max:500000','featured_media_id'=>['nullable','integer',Rule::exists('media','id')->where('is_private',0)],'gallery'=>'nullable|array|max:30','gallery.*'=>['integer','distinct',Rule::exists('media','id')->where('is_private',0)],
            'hero_media_id'=>['nullable','integer',Rule::exists('media','id')->where('is_private',0)],'hero_mobile_media_id'=>['nullable','integer',Rule::exists('media','id')->where('is_private',0)],'related_ids'=>'nullable|array|max:24','related_ids.*'=>'integer|distinct|exists:contents,id','term_id'=>'nullable|exists:terms,id','parent_id'=>['nullable','integer',Rule::exists('contents','id')->where('type','page')],'sku'=>['nullable','string','max:100',Rule::unique('products','sku')->ignore($record?->id,'content_id')],'price'=>'nullable|numeric|min:0|max:999999999999999','sale_price'=>'nullable|numeric|min:0|max:999999999999999','currency'=>['nullable','string','size:3','regex:/^[A-Z]{3}$/'],
            'custom_fields'=>'nullable|array|max:100','blocks'=>'nullable|array|max:40','term_ids'=>'nullable|array|max:30','term_ids.*'=>'integer|distinct|exists:terms,id','locale'=>['nullable',Rule::in(['vi','en'])],'translation_group'=>'nullable|uuid','template_key'=>'nullable|exists:cms_templates,key','featured'=>'nullable|boolean','layout'=>['required',Rule::in(array_keys(config('cms.layouts')))],'seo_title'=>'nullable|string|max:250','seo_description'=>'nullable|string|max:1000','noindex'=>'nullable|boolean','toc_enabled'=>'nullable|boolean',
        ])->after(function($validator) use ($type,$record){
            if ($type === 'product') {
                $price = $validator->getData()['price'] ?? null;
                $sale = $validator->getData()['sale_price'] ?? null;
                if ($sale !== null && $price !== null && (float)$sale > (float)$price) {
                    $validator->errors()->add('sale_price', 'Giá khuyến mãi không được lớn hơn giá gốc.');
                }
                if ($sale !== null && $price === null) {
                    $validator->errors()->add('sale_price', 'Cần nhập giá gốc khi có giá khuyến mãi.');
                }
            }
            if ($type === 'page') {
                $parentId = $validator->getData()['parent_id'] ?? null;
                if ($parentId !== null && $this->wouldCreatePageCycle($record?->id, (int)$parentId)) {
                    $validator->errors()->add('parent_id', 'Trang cha không hợp lệ (tạo vòng lặp).');
                }
            }
        })->validate();
        $v['body']=$this->sanitizer->clean($v['body']??'');
        $bodyMediaIds = app(ContentBodyRenderer::class)->mediaIds($v['body']);
        if ($bodyMediaIds && \App\Models\Media::query()->whereIn('id', $bodyMediaIds)->where('is_private', false)->count() !== count($bodyMediaIds)) {
            throw ValidationException::withMessages(['body' => 'Ảnh nội dung không tồn tại hoặc là media riêng tư.']);
        }
        if ($bodyMediaIds) $v['body'] = app(ContentBodyRenderer::class)->render($v['body']);
        $v['custom_fields']=app(FieldEngine::class)->validate($type,$v['custom_fields']??[]);
        $v['blocks']=app(\App\Cms\Rendering\BlockEngine::class)->validate($v['blocks']??[]);
        $v['locale']=$v['locale']??$record?->locale??'vi';
        $v['translation_group']=$v['translation_group']??$record?->translation_group??(string)Str::uuid();
        $v['featured']=(bool)($v['featured']??$record?->featured??false);
        $v['toc_enabled']=(bool)($v['toc_enabled']??$record?->toc_enabled??true);
        $v['noindex']=(bool)($v['noindex']??$record?->noindex??false);
        if(Content::where('translation_group',$v['translation_group'])->where('locale',$v['locale'])->when($record,fn($q)=>$q->where('id','!=',$record->id))->exists())throw ValidationException::withMessages(['locale'=>'Nhóm dịch đã có ngôn ngữ này.']);
        if(!empty($v['translation_group']) && ($peer=Content::where('translation_group',$v['translation_group'])->first()) && $peer->type!==$type)throw ValidationException::withMessages(['translation_group'=>'Nhóm dịch phải cùng loại nội dung.']);
        if (!empty($v['custom_path'])) $v['custom_path']=$this->urls->normalize($v['custom_path']);
        if ($type!=='product') {$v['sku']=null;$v['price']=null;$v['sale_price']=null;$v['currency']=null;} else { $v['currency'] = $v['currency'] ?? 'VND'; }
        try {
            return DB::transaction(function() use ($actor,$type,$v,$record,$expectedVersion,$bodyMediaIds){
                $content=$record ? Content::lockForUpdate()->findOrFail($record->id) : new Content(['uuid'=>(string)Str::uuid(),'type'=>$type]);
                if ($record && ($content->type!==$type || $content->lock_version!==$expectedVersion)) throw ValidationException::withMessages(['title'=>'Bản nháp đã thay đổi. Hãy tải lại trang.']);
                $content->fill(\Illuminate\Support\Arr::except($v,ContentDetails::FIELDS));$content->workflow='draft';$content->schedule_at=null;$content->scheduled_revision_id=null;$content->scheduled_by=null;$content->lock_version=($content->lock_version??0)+1;$content->save();
                $this->details->write($content,$v,$record===null);
                $revision=ContentRevision::create(['content_id'=>$content->id,'revision_no'=>$content->lock_version,'snapshot'=>$this->snapshot($content),'actor_id'=>$actor->id]);
                foreach ($bodyMediaIds as $sortOrder => $mediaId) {
                    $media = \App\Models\Media::find($mediaId);
                    if ($media) app(\App\Cms\Media\MediaManager::class)->registerUsage($media, 'content-body', $content->id, 'inline', $revision->id, $sortOrder);
                }
                Audit::record('draft.saved','content',$content->id,$actor->id);
                return $content;
            });
        } catch (QueryException $e) {
            if (in_array((string)$e->getCode(), ['23000','23505'], true)) {
                $msg = (string) $e->getMessage();
                if (str_contains($msg, 'sku')) {
                    throw ValidationException::withMessages(['sku' => 'SKU đã tồn tại.']);
                }
                throw ValidationException::withMessages(['title' => 'Dữ liệu bị trùng hoặc xung đột. Vui lòng kiểm tra lại.']);
            }
            throw $e;
        }
    }
    private function snapshot(Content $c): array {
        return $c->only(['title','slug','custom_path','featured_media_id','gallery','related_ids','term_id','featured','seo_title','seo_description','noindex','toc_enabled','term_ids','locale','translation_group']) + $this->details->read($c);
    }
    public function publish(User $actor,Content $record,?int $scheduledRevision=null): void {
        $this->authorize($actor,'content.publish');
        try {
            DB::transaction(function() use ($record,$actor,$scheduledRevision){
                $c=Content::lockForUpdate()->findOrFail($record->id);
                $revision=ContentRevision::where('content_id',$c->id)->where('revision_no',$c->lock_version)->firstOrFail();
                if(in_array($c->workflow,['trash','archived','private'],true))throw ValidationException::withMessages(['workflow'=>'Nội dung đã lưu trữ/riêng tư/đã xóa không thể xuất bản.']);
                if($scheduledRevision!==null && ($c->scheduled_revision_id!==$scheduledRevision || $revision->id!==$scheduledRevision || !$c->schedule_at || $c->schedule_at->isFuture()))return;
                abort_unless(app(TypeRegistry::class)->exists($c->type),422);
                // Publication always uses the saved revision, never the live draft tables.
                $this->details->relation($c)->firstOrFail();
                $snapshot=$revision->snapshot;
                $snapshot['custom_fields']=app(FieldEngine::class)->publicValues($c->type,app(FieldEngine::class)->validate($c->type,$snapshot['custom_fields']??[]));
                $snapshot['template_blocks']=($template=\App\Models\CmsTemplate::where('key',$snapshot['template_key']??'')->first())?app(\App\Cms\Rendering\BlockEngine::class)->validate($template->blocks??[]):[];
                $existingPublished = PublishedContent::query()->where('content_id', $c->id)->lockForUpdate()->first();
                $publicationTime = now();
                $published=PublishedContent::updateOrCreate(['content_id'=>$c->id],['revision_id'=>$revision->id,'type'=>$c->type,'title'=>$c->title,'term_id'=>$c->term_id,'price'=>$c->type==='product'?($snapshot['price']??null):null,'featured'=>$c->featured,'snapshot'=>$snapshot,'locale'=>$c->locale,'translation_group'=>$c->translation_group,'published_at'=>$existingPublished?->published_at ?? $publicationTime,'updated_at'=>$publicationTime]);
                $homepageLocale = DB::table('cms_homepages')->where('content_id', $c->id)->value('locale');
                if ($homepageLocale !== null && (string) $homepageLocale !== (string) $c->locale) {
                    throw ValidationException::withMessages(['locale' => 'Hãy gỡ hoặc chuyển homepage trước khi đổi ngôn ngữ của trang.']);
                }
                if ($homepageLocale !== null) $this->urls->assignHomepage($c, (string) $homepageLocale);
                else $this->urls->reserve($c,$this->urls->canonicalPath($c));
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
    private function assertNotHomepageOrReplaced(Content $content, ?int $replacementContentId = null): void
    {
        $homeRows = DB::table('cms_homepages')->where('content_id', $content->id)->get();
        if ($homeRows->isEmpty()) return;
        if ($replacementContentId !== null) {
            $replacement = Content::find($replacementContentId);
            if (!$replacement || $replacement->type !== 'page' || $replacement->id === $content->id) {
                throw ValidationException::withMessages(['homepage' => 'Trang thay thế homepage không hợp lệ.']);
            }
            foreach ($homeRows as $row) {
                $this->setHomepageRecord($replacement, (string)$row->locale);
            }
            return;
        }
        throw ValidationException::withMessages(['homepage' => 'Không thể gỡ xuất bản trang đang là homepage. Hãy đặt homepage thay thế trước.']);
    }

    private function setHomepageRecord(Content $record, string $locale): void
    {
        if ($record->type !== 'page') throw ValidationException::withMessages(['homepage' => 'Chỉ trang mới có thể làm homepage.']);
        if ((string) $record->locale !== $locale) throw ValidationException::withMessages(['homepage' => 'Ngôn ngữ homepage phải khớp với ngôn ngữ của trang.']);
        $detail = DB::table('pages')->where('content_id', $record->id)->first();
        if ($detail && $detail->parent_id !== null) throw ValidationException::withMessages(['homepage' => 'Homepage phải là trang gốc (không có trang cha).']);
        if (!PublishedContent::where('content_id', $record->id)->exists()) throw ValidationException::withMessages(['homepage' => 'Chỉ trang đã xuất bản mới có thể làm homepage.']);
        DB::table('cms_homepages')->updateOrInsert(
            ['locale' => $locale],
            ['content_id' => $record->id, 'updated_at' => now(), 'created_at' => now()]
        );
        $this->urls->assignHomepage($record, $locale);
    }

    public function setHomepage(User $actor, Content $record, ?string $locale = null): void
    {
        $this->authorize($actor, 'content.publish');
        DB::transaction(function () use ($actor, $record, $locale) {
            $c = Content::lockForUpdate()->findOrFail($record->id);
            $loc = $locale ?? $c->locale ?? app()->getLocale();
            $this->setHomepageRecord($c, $loc);
            Audit::record('homepage.set', 'content', $c->id, $actor->id);
        });
    }

    public function unpublish(User $actor,Content $record, ?int $replacementHomepageId = null): void {
        $this->authorize($actor,'content.publish');
        DB::transaction(function()use($record,$actor,$replacementHomepageId){$c=Content::lockForUpdate()->findOrFail($record->id);$this->assertNotHomepageOrReplaced($c,$replacementHomepageId);PublishedContent::where('content_id',$c->id)->delete();$c->update(['published_revision_id'=>null,'published_at'=>null,'workflow'=>'draft','schedule_at'=>null,'scheduled_revision_id'=>null,'scheduled_by'=>null]);Audit::record('unpublished','content',$c->id,$actor->id);});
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
    public function approve(User $actor,Content $record):void {
        $this->authorize($actor,'content.publish');
        DB::transaction(function()use($actor,$record){
            $c=Content::lockForUpdate()->findOrFail($record->id);
            if($c->workflow!=='review')throw ValidationException::withMessages(['workflow'=>'Chỉ duyệt được nội dung đang chờ review.']);
            $c->update(['workflow'=>'approved']);
            Audit::record('content.approved','content',$c->id,$actor->id);
        });
    }
    public function archive(User $actor,Content $record):void {
        $this->authorize($actor,'content.publish');
        DB::transaction(function()use($actor,$record){
            $c=Content::lockForUpdate()->findOrFail($record->id);
            $this->assertNotHomepageOrReplaced($c);
            PublishedContent::where('content_id',$c->id)->delete();
            $c->update(['workflow'=>'archived','archived_at'=>now(),'published_revision_id'=>null,'published_at'=>null,'schedule_at'=>null,'scheduled_revision_id'=>null,'scheduled_by'=>null,'unpublish_at'=>null]);
            Audit::record('content.archived','content',$c->id,$actor->id);
        });
    }
    public function setPrivate(User $actor,Content $record):void {
        $this->authorize($actor,'content.publish');
        DB::transaction(function()use($actor,$record){
            $c=Content::lockForUpdate()->findOrFail($record->id);
            $this->assertNotHomepageOrReplaced($c);
            PublishedContent::where('content_id',$c->id)->delete();
            $c->update(['workflow'=>'private','published_revision_id'=>null,'published_at'=>null,'schedule_at'=>null,'scheduled_revision_id'=>null,'scheduled_by'=>null,'unpublish_at'=>null]);
            Audit::record('content.private','content',$c->id,$actor->id);
        });
    }
    public function trash(User $actor,Content $record):void {
        $this->authorize($actor,'content.write');
        DB::transaction(function()use($actor,$record){
            $c=Content::lockForUpdate()->findOrFail($record->id);
            $this->assertNotHomepageOrReplaced($c);
            PublishedContent::where('content_id',$c->id)->delete();
            $c->update(['workflow'=>'trash','trashed_at'=>now(),'archived_at'=>null,'published_revision_id'=>null,'published_at'=>null,'schedule_at'=>null,'scheduled_revision_id'=>null,'scheduled_by'=>null,'unpublish_at'=>null]);
            Audit::record('content.trashed','content',$c->id,$actor->id);
        });
    }
    public function restoreFromTrash(User $actor,Content $record):void {
        $this->authorize($actor,'content.write');
        DB::transaction(function()use($actor,$record){
            $c=Content::lockForUpdate()->findOrFail($record->id);
            if($c->workflow!=='trash')throw ValidationException::withMessages(['workflow'=>'Chỉ khôi phục được nội dung trong thùng rác.']);
            $c->update(['workflow'=>'draft','trashed_at'=>null]);
            Audit::record('content.restored_from_trash','content',$c->id,$actor->id);
        });
    }
    public function scheduleUnpublish(User $actor,Content $record,string $date):void {
        $this->authorize($actor,'content.publish');$at=\Carbon\Carbon::parse($date,config('app.timezone'));
        if(!$at->isFuture())throw ValidationException::withMessages(['date'=>'Chọn thời gian tương lai.']);
        DB::transaction(function()use($actor,$record,$at){
            $c=Content::lockForUpdate()->findOrFail($record->id);
            abort_unless(PublishedContent::where('content_id',$c->id)->exists(),422);
            $c->update(['unpublish_at'=>$at,'scheduled_by'=>$actor->id]);
            Audit::record('content.unpublish_scheduled','content',$c->id,$actor->id);
        });
    }
    /** Idempotent: only acts when an unpublish is due; safe to re-run. */
    public function executeScheduledUnpublish(User $actor,Content $record):bool {
        $this->authorize($actor,'content.publish');
        return DB::transaction(function()use($actor,$record){
            $c=Content::lockForUpdate()->findOrFail($record->id);
            if(!$c->unpublish_at||$c->unpublish_at->isFuture())return false;
            $this->assertNotHomepageOrReplaced($c);
            PublishedContent::where('content_id',$c->id)->delete();
            $c->update(['published_revision_id'=>null,'published_at'=>null,'workflow'=>'draft','unpublish_at'=>null,'schedule_at'=>null,'scheduled_revision_id'=>null,'scheduled_by'=>null]);
            Audit::record('content.unpublished_scheduled','content',$c->id,$actor->id);
            return true;
        });
    }
    /** Diff two revision snapshots as flat dot-path => [from,to] entries. */
    public function compareRevisions(Content $record,int $fromRevisionId,int $toRevisionId):array {
        $from=$record->revisions()->findOrFail($fromRevisionId)->snapshot??[];
        $to=$record->revisions()->findOrFail($toRevisionId)->snapshot??[];
        $flat=function(array $arr,string $prefix='')use(&$flat){
            $out=[];
            foreach($arr as $k=>$v){
                $path=$prefix===''?(string)$k:$prefix.'.'.$k;
                if(is_array($v)&&!array_is_list($v)){$out=array_merge($out,$flat($v,$path));}
                else{$out[$path]=$v;}
            }
            return $out;
        };
        $f=$flat($from);$t=$flat($to);$diff=[];
        foreach(array_unique(array_merge(array_keys($f),array_keys($t))) as $key){
            $fv=$f[$key]??null;$tv=$t[$key]??null;
            if($fv!==$tv)$diff[$key]=['from'=>$fv,'to'=>$tv];
        }
        return $diff;
    }
    /** Autosave: no-op when the submitted fields already match the latest revision. */
    public function autosave(User $actor,Content $record,array $data,?int $expectedVersion=null):Content {
        $this->authorize($actor,'content.write');
        $latest=$record->revisions()->orderByDesc('revision_no')->first();
        if($latest){
            $snapshot=$latest->snapshot??[];
            $unchanged=true;
            foreach(['title','body','excerpt','seo_title','seo_description','featured_media_id','layout'] as $key){
                if(array_key_exists($key,$data)&&($snapshot[$key]??null)!=($data[$key]??null)){$unchanged=false;break;}
            }
            if($unchanged)return $record->fresh();
        }
        return $this->saveDraft($actor,$record->type,$data,$record,$expectedVersion);
    }
    /** Create a bound, expiring preview grant for the current draft revision. Plain token is returned once. */
    public function createPreviewGrant(User $actor,Content $record,int $minutes=30):array {
        $this->authorize($actor,'content.write');
        $minutes=max(1,min($minutes,1440));
        $revision=$record->revisions()->where('revision_no',$record->lock_version)->firstOrFail();
        $plain=Str::random(48);
        $grant=\App\Models\ContentPreviewGrant::create(['content_id'=>$record->id,'revision_id'=>$revision->id,'token_hash'=>hash('sha256',$plain),'actor_id'=>$actor->id,'expires_at'=>now()->addMinutes($minutes)]);
        return ['token'=>$plain,'url'=>route('cms.preview',['token'=>$plain]),'expires_at'=>$grant->expires_at,'grant'=>$grant];
    }
    public function findPreviewGrant(string $plain):?\App\Models\ContentPreviewGrant {
        if(strlen($plain)<16)return null;
        $grant=\App\Models\ContentPreviewGrant::where('token_hash',hash('sha256',$plain))->with(['content','revision'])->first();
        return ($grant&&$grant->expires_at->isFuture())?$grant:null;
    }
    public function restore(User $actor,Content $record,int $revisionId):Content {
        $this->authorize($actor,'content.write');$revision=$record->revisions()->findOrFail($revisionId);
        return $this->saveDraft($actor,$record->type,$revision->snapshot,$record,(int)$record->lock_version);
    }
}
