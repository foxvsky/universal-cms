<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Đặt lại mật khẩu</title></head>
<body>
<h1>Đặt lại mật khẩu</h1>
<form method="POST" action="{{route('cms.reset-password', $token)}}">
@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label>Email</label>
<input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required>
<label>Mật khẩu mới (tối thiểu 12 ký tự)</label>
<input type="password" name="password" required minlength="12">
<label>Xác nhận mật khẩu</label>
<input type="password" name="password_confirmation" required>
<button>Đặt lại</button>
</form>
</body>
</html>
