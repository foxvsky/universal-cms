<?php
namespace App\Cms\Forms;
use App\Models\{CmsForm,CmsLead};
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\{Rule,ValidationException};
final class FormEngine {
 public function validateDefinition(array $fields):array {
    $v=Validator::make(['fields'=>$fields],['fields'=>'required|array|min:1|max:25','fields.*.key'=>'required|distinct|regex:/^[a-z][a-z0-9_]{0,63}$/D','fields.*.label'=>'required|string|max:150','fields.*.type'=>['required',Rule::in(['text','email','phone','textarea','number','select'])],'fields.*.required'=>'boolean','fields.*.choices'=>'nullable|array|max:50','fields.*.choices.*'=>'string|max:150'])->validate();
    foreach($v['fields'] as $field)if($field['type']==='select'&&empty($field['choices']))throw ValidationException::withMessages(['fields'=>'Select phải có lựa chọn.']);
    return array_values($v['fields']);
 }
 public function submit(CmsForm $form,array $data):CmsLead {
    abort_unless($form->enabled,404);
    Validator::make($data,['consent'=>'accepted','website'=>'nullable|string|max:0','fields'=>'present|array|max:25'])->validate();
    $rules=[];
    foreach($this->validateDefinition($form->fields) as $field){
        $rules[$field['key']]=[($field['required']??false)?'required':'nullable',...match($field['type']){
            'email'=>['email','max:190'],'phone'=>['string','max:32','regex:/^[+0-9 ()-]+$/'],'number'=>['numeric','between:-9999999999,9999999999'],
            'textarea'=>['string','max:2000'],'select'=>[Rule::in(array_keys($field['choices']))],default=>['string','max:190'],
        }];
    }
    $payload=Validator::make($data['fields'],$rules)->validate();
    return CmsLead::create(['form_id'=>$form->id,'payload'=>$payload,'status'=>'new','consented_at'=>now(),'consent_text'=>$form->consent_label,'expires_at'=>now()->addDays(max(1,min(365,$form->retention_days)))]);
 }
}
