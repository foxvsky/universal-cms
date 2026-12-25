<?php
namespace App\Policies;
use App\Models\User;
class MediaPolicy extends CmsPolicy {
 protected string $scope='media';
 public function view(User $user,$record):bool{return parent::view($user,$record)&&(!$record->is_private||$user->role==='super_admin'||(int)$record->owner_id===(int)$user->id);}
 public function update(User $user,$record):bool{return $this->view($user,$record)&&parent::update($user,$record);}
}
