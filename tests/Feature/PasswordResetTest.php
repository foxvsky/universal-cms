<?php
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
uses(RefreshDatabase::class);

it('sends a reset link for an active user',function(){
    Notification::fake();
    $user=User::create(['name'=>'T','email'=>'t@example.test','password'=>'FixtureOnly_123!','role'=>'admin','active'=>true]);
    $this->post('/forgot-password',['email'=>'t@example.test']);
    Notification::assertSentTo($user,ResetPasswordNotification::class);
});
it('does not send for unknown email',function(){
    Notification::fake();
    $this->post('/forgot-password',['email'=>'unknown@example.test']);
    Notification::assertNothingSent();
});
it('does not send for inactive user',function(){
    Notification::fake();
    $user=User::create(['name'=>'T','email'=>'t2@example.test','password'=>'FixtureOnly_123!','role'=>'admin','active'=>false]);
    $this->post('/forgot-password',['email'=>'t2@example.test']);
    Notification::assertNothingSent();
});
it('resets password with token',function(){
    $user=User::create(['name'=>'T','email'=>'t3@example.test','password'=>'OldPassword_123!','role'=>'admin','active'=>true]);
    $token=Password::createToken($user);
    $this->get('/reset-password/'.$token)->assertOk();
    $this->post('/reset-password',['token'=>$token,'email'=>'t3@example.test','password'=>'NewPassword_123!','password_confirmation'=>'NewPassword_123!']);
    expect(Hash::check('NewPassword_123!',$user->fresh()->password))->toBeTrue();
});
it('rejects reset with invalid token',function(){
    $user=User::create(['name'=>'T','email'=>'t4@example.test','password'=>'OldPassword_123!','role'=>'admin','active'=>true]);
    $this->post('/reset-password',['token'=>'bad','email'=>'t4@example.test','password'=>'NewPassword_123!','password_confirmation'=>'NewPassword_123!']);
    expect(Hash::check('OldPassword_123!',$user->fresh()->password))->toBeTrue();
});
