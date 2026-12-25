<?php
namespace App\Policies;
use App\Models\User;
class UserPolicy extends CmsPolicy {
 public function viewAny(User $user):bool{return $user->active && $user->role==='super_admin';}
 public function create(User $user):bool{return $this->viewAny($user);}
 public function update(User $user,$record):bool{return $this->viewAny($user) && $record->id!==$user->id && $record->role!=='super_admin';}
}
