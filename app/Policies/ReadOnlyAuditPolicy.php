<?php
namespace App\Policies;
use App\Models\User;
class ReadOnlyAuditPolicy extends CmsPolicy {
 public function viewAny(User $user):bool{return $user->active&&($user->role==='super_admin'||$user->allows('seo.read'));}
 public function create(User $user):bool{return false;}
 public function update(User $user,$record):bool{return false;}
}
