<?php
namespace App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\{DB,Gate,Validator};
use Illuminate\Validation\Rule;
class EditRecord extends \Filament\Resources\Pages\EditRecord {
 protected static string $resource=UserResource::class;
 protected function handleRecordUpdate(Model $record,array $data):Model {
    return DB::transaction(function()use($record,$data){
        $record=\App\Models\User::lockForUpdate()->findOrFail($record->id);
        Gate::authorize('update',$record);
        $v=Validator::make($data,[
            'name'=>'required|string|max:100','email'=>['required','email','max:190',Rule::unique('users','email')->ignore($record->id)],
            'password'=>'nullable|string|min:12|max:128','role'=>'required|in:admin,editor,seo',
            'cms_role_id'=>'nullable|integer|exists:cms_roles,id','active'=>'required|boolean',
        ])->validate();
        if(empty($v['password']))unset($v['password']);
        $record->fill($v);
        $revoke=$record->isDirty(['active','password','role','cms_role_id','email']);
        if($revoke)$record->setRememberToken(\Illuminate\Support\Str::random(60));
        $record->save();
        if($revoke)DB::table('sessions')->where('user_id',$record->id)->delete();
        \App\Cms\Core\Audit::record('security.user_updated','user',$record->id,auth()->id());
        return $record;
    });
 }
}
