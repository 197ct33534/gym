@props(['title'])
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" href="/icons/apple-180-v1.png">
<meta name="theme-color" content="#09090b">
<title>{{ $title }} · FIT90</title>
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body @auth data-private @endauth @if(request()->is('/') && auth()->guest()) data-signed-out @endif>
<div id="offline-notice" hidden tabindex="-1" role="alert" class="sticky top-0 z-50 bg-amber-200 text-zinc-950 p-3">Đang ngoại tuyến. Thay đổi chưa được lưu. Kết nối lại trước khi gửi.</div>
<header class="py-3">
<div class="flex justify-between items-center gap-3">
<a class="text-white text-3xl font-black italic tracking-tighter" href="/">FIT<span class="text-lime-300">90</span></a>
@auth
<form method="post" action="/logout">@csrf<button class="text-zinc-400 hover:text-white text-sm px-3">Đăng xuất</button></form>
@endauth
</div>
@auth
@if(auth()->user()->hasVerifiedEmail())
<nav class="mt-3 grid grid-cols-3 sm:grid-cols-6 lg:flex lg:flex-wrap gap-1 text-sm" aria-label="Điều hướng chính">
@foreach(['dashboard'=>'Tổng quan','workout-plans'=>'Tập luyện','progress'=>'Tiến độ','diary'=>'Nhật ký','meal-plans'=>'Thực đơn','foods'=>'Kho món','habits'=>'Thói quen','conversations'=>'AI Coach','reports'=>'Báo cáo','profile'=>'Hồ sơ','goals'=>'Mục tiêu'] as $path=>$label)
@continue($path==='goals' && !auth()->user()->profile)
@php($current=request()->is($path,$path.'/*') || ($path==='workout-plans' && request()->is('workouts','workouts/*','exercises','exercises/*')) || ($path==='diary' && request()->is('recognitions','recognitions/*')))
<a href="/{{ $path }}" @if($current) aria-current="page" @endif class="rounded-lg px-2 justify-center text-center {{ $current?'bg-lime-300 text-zinc-950':'text-zinc-300 hover:bg-zinc-800 hover:text-lime-300' }}">{{ $label }}</a>
@endforeach
</nav>
@endif
@endauth
</header>
<main class="py-5">
@if(session('status'))<p role="status" class="notice">{{ session('status') === 'verification-link-sent' ? 'Đã gửi lại thư xác minh.' : session('status') }}</p>@endif
@if(isset($errors) && $errors->any())<ul role="alert" class="notice text-red-200">@foreach($errors->messages() as $name=>$messages)@foreach($messages as $error)@once($error)<li data-field="{{ $name }}">{{ $error }}</li>@endonce @endforeach @endforeach</ul>@endif
{{ $slot }}
</main>
<footer class="mt-6 pt-4 border-t border-zinc-800 text-sm text-zinc-400">
<div class="flex items-center justify-between gap-4"><strong>FIT90</strong><span>Nhật ký sức khỏe cá nhân</span></div>
<details class="mt-3" id="install-guide"><summary class="cursor-pointer text-lime-300 py-3">Cách cài FIT90</summary>
<p>Trong Chrome hoặc Edge, mở menu trình duyệt và chọn cài ứng dụng. Trên iPhone, mở Safari và chọn Chia sẻ → Thêm vào màn hình chính. Nếu không thấy tùy chọn cài, hãy mở trang bằng trình duyệt ngoài. FIT90 cần mạng để ghi nhật ký.</p></details>
</footer>
<dialog id="confirm-action" class="m-auto w-11/12 max-w-md rounded-2xl bg-zinc-900 text-white p-6 backdrop:bg-black/75" aria-labelledby="confirm-text">
<p id="confirm-text" class="text-lg font-semibold break-words"></p>
<div class="flex gap-3 flex-wrap mt-5"><button type="button" data-dismiss class="chip" autofocus>Quay lại</button><button type="button" data-accept class="primary">Xác nhận</button></div>
</dialog>
</body>
</html>
