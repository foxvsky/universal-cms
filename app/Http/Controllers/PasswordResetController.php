<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
class PasswordResetController {
 public function requestForm(){return view('auth.forgot-password');}
 public function sendLink(Request $request){
  $request->validate(['email'=>'required|email']);
  $user=User::where('email',$request->input('email'))->first();
  if($user&&!$user->active)return redirect()->route('cms.forgot-password')->with('status','Mật khẩu đã đặt lại.');
  $status=Password::sendResetLink($request->only('email'));
  return redirect()->route('cms.forgot-password')->with($status?'status':'status_error', $status);
 }
 public function showResetForm(string $token){return view('auth.reset-password',['token'=>$token]);}
 public function reset(Request $request){
  $request->validate(['token'=>'required','email'=>'required|email','password'=>'required|string|min:12','password_confirmation'=>'required|string']);
  $status=Password::reset($request->only('email','password','password_confirmation','token'),function($user,$pass){$user->forceFill(['password'=>$pass])->save();});
  if($status)return redirect('/')->with('status','Mật khẩu đã đặt lại.');
  return back()->withErrors(['email'=>'Token không hợp lệ hoặc đã hết hạn.']);
 }
}
