<?php
namespace App\Policies;
use App\Models\User;
class CmsPolicy {
 protected string $scope='content';
 public function viewAny(User $user):bool{return $user->allows($this->scope.'.read');}
 public function view(User $user,$record):bool{return $this->viewAny($user);}
 public function create(User $user):bool{return $user->allows($this->scope.'.write');}
 public function update(User $user,$record):bool{return $this->create($user);}
 public function delete(User $user,$record):bool{return false;}
 public function deleteAny(User $user):bool{return false;}
 public function restore(User $user,$record):bool{return false;}
 public function forceDelete(User $user,$record):bool{return false;}
}
