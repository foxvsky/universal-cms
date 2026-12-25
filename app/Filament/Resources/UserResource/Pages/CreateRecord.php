<?php
namespace App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=UserResource::class;
 protected function mutateFormDataBeforeCreate(array $data):array {
    abort_unless(auth()->user()?->active && auth()->user()?->role==='super_admin',403);
    return \Illuminate\Support\Facades\Validator::make($data,[
        'name'=>'required|string|max:100','email'=>'required|email|max:190|unique:users,email',
        'password'=>'required|string|min:12|max:128','role'=>'required|in:admin,editor,seo',
        'cms_role_id'=>'nullable|integer|exists:cms_roles,id','active'=>'required|boolean',
    ])->validate();
 }}
