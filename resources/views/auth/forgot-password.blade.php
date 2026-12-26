<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Quên mật khẩu</title></head>
<body>
<h1>Quên mật khẩu</h1>
@if(session('status'))<p>{{session('status')}}</p>@endif
<form method="POST" action="{{route('cms.forgot-password')}}">
@csrf
<label>Email</label>
<input type="email" name="email" required>
<button>Đặt lại link</button>
</form>
</body>
</html>
