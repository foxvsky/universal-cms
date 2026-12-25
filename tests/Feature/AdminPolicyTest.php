<?php
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);
it('denies inactive and editor sensitive operations',function(){
 $u=new User(['role'=>'editor','active'=>true]);
 expect($u->allows('content.write'))->toBeTrue()->and($u->allows('settings.write'))->toBeFalse()->and($u->allows('content.publish'))->toBeFalse();
 $u->active=false;expect($u->allows('content.write'))->toBeFalse();
});
