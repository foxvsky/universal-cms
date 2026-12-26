<?php
use App\Models\User;
use App\Models\LoginHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);
it('records a login history entry on Login event',function(){
    $user=User::create(['name'=>'T','email'=>'t@example.test','password'=>'FixtureOnly_123!','role'=>'admin','active'=>true]);
    event(new \Illuminate\Auth\Events\Login('web',$user,false));
    $row=LoginHistory::firstOrFail();
    expect($row->user_id)->toBe($user->id);
});
