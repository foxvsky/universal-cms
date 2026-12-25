<?php
namespace App\Cms\Core;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\{Rule,ValidationException};
use App\Cms\Content\TypeRegistry;
final class DefinitionValidator {
 public function validate(string $kind,array $data,?\Illuminate\Database\Eloquent\Model $record=null):array {
    if($record && in_array($kind,['type','field','template'],true)){
        $data['key']=$record->key;
        if($kind==='field'){$data['content_type']=$record->content_type;$data['field_type']=$record->field_type;}
    }
    if($kind==='template'){$data['blocks']=app(\App\Cms\Rendering\BlockEngine::class)->validate($data['blocks']??[]);}
    if($kind==='role'){$data['permissions']=array_values(array_intersect(config('cms.assignable_permissions'),$data['permissions']??[]));}
    if($kind==='form'){$data['fields']=app(\App\Cms\Forms\FormEngine::class)->validateDefinition($data['fields']??[]);}
    if($kind==='type'){
        if(array_key_exists($data['key']??'',config('cms.types')))throw ValidationException::withMessages(['key'=>'Loại mặc định được bảo vệ.']);
        if(!str_contains($data['pattern']??'','{slug}'))throw ValidationException::withMessages(['pattern'=>'Pattern yêu cầu {slug}.']);
        app(\App\Cms\Routing\UrlRegistry::class)->normalize(str_replace('{slug}','example-slug',$data['pattern']));
    }
    if($kind==='field'){
        Validator::make($data,['content_type'=>['required',Rule::in(array_keys(app(TypeRegistry::class)->options()))],'key'=>['required','regex:/^[a-z][a-z0-9_]{0,63}$/D',Rule::unique('field_definitions','key')->where('content_type',$data['content_type'])->ignore($record?->id)],'field_type'=>['required',Rule::in(['text','textarea','number','boolean','select','date','media'])],'choices'=>'nullable|array|max:100','choices.*'=>'string|max:150'])->validate();
        // Avoid making an existing publicly projected field private without removing it immediately.
        if($record && $record->is_public && !($data['is_public']??false))throw ValidationException::withMessages(['is_public'=>'Không đổi field đã công khai sang riêng tư; hãy gỡ nội dung và tạo field mới.']);
    }
    return $data;
 }
}
