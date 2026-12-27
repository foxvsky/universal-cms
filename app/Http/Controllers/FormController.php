<?php
namespace App\Http\Controllers;
use App\Models\CmsForm;
use App\Cms\Forms\FormEngine;
use Illuminate\Http\Request;
class FormController {
 public function show(string $key){$form=CmsForm::where('key',$key)->where('enabled',true)->firstOrFail();$seo=app(\App\Cms\Content\SeoResolver::class)->page('website',$form->name,'Biểu mẫu liên hệ: '.$form->name,'/forms/'.$form->key,['indexable'=>false]);return view('cms.form-page',compact('form','seo'));}
 public function submit(Request $request,string $key){
    $form=CmsForm::where('key',$key)->where('enabled',true)->firstOrFail();
    // Explicitly avoid flashing submitted personal data to the session.
    try{app(FormEngine::class)->submit($form,$request->all());}
    catch(\Illuminate\Validation\ValidationException $e){return redirect()->route('cms.form',$key)->withErrors($e->errors());}
    return redirect()->route('cms.form',$key)->with('cms_success','Đã gửi thông tin. Cảm ơn bạn.');
 }
}
