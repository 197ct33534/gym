@php
[$title,$endpoint,$button] = match($screen) {
    'login'=>['Đăng nhập','login.store','Đăng nhập'],
    'register'=>['Tạo tài khoản','register.store','Đăng ký'],
    'verify'=>['Xác minh email','verification.send','Gửi lại email'],
    'forgot'=>['Quên mật khẩu','password.email','Gửi liên kết đặt lại'],
    'reset'=>['Đặt lại mật khẩu','password.update','Lưu mật khẩu mới'],
    'confirm'=>['Xác nhận mật khẩu','password.confirm.store','Xác nhận'],
};
@endphp
<x-shell :title="$title">
<form method="post" action="{{ route($endpoint) }}" class="panel mx-auto max-w-md space-y-5">
@csrf
<h1>{{ $title }}</h1>
@if($screen==='verify')
<p>Mở liên kết trong thư gửi đến <strong class="break-all">{{ auth()->user()->email }}</strong> trên trình duyệt này để tiếp tục.</p>
@else
@if($screen==='register')<x-field name="name" label="Họ tên" autocomplete="name" required maxlength="255"/>@endif
@if($screen==='reset')<input type="hidden" name="token" value="{{ request()->route('token') }}">@endif
@if($screen!=='confirm')<x-field name="email" label="Email" type="email" :value="request()->query('email')" autocomplete="email" required/>@endif
@if($screen!=='forgot')
<x-field name="password" :label="in_array($screen,['register','reset'])?'Mật khẩu mới · ít nhất 8 ký tự':'Mật khẩu'" type="password" :autocomplete="in_array($screen,['register','reset'])?'new-password':'current-password'" required/>
@endif
@if(in_array($screen,['register','reset']))<x-field name="password_confirmation" label="Nhập lại mật khẩu" type="password" autocomplete="new-password" required/>@endif
@endif
<button class="primary">{{ $button }}</button>
@if($screen==='login')
<div class="flex justify-between text-sm"><a href="/forgot-password">Quên mật khẩu?</a><a href="/register">Tạo tài khoản</a></div>
@elseif(in_array($screen,['register','forgot','reset']))<a href="/login">Về đăng nhập</a>@endif
</form>
</x-shell>
