@props(['title'])
@php
$landing=request()->is('/');
$member=auth()->user();
$app=$member && $member->hasVerifiedEmail() && !$landing;
$groups=['Theo dõi'=>['dashboard'=>'Tổng quan','workout-plans'=>'Tập luyện','progress'=>'Tiến độ','habits'=>'Thói quen','reports'=>'Báo cáo'],'Dinh dưỡng'=>['diary'=>'Nhật ký ăn uống','meal-plans'=>'Thực đơn','foods'=>'Kho thực phẩm'],'Cá nhân'=>['conversations'=>'AI Coach','goals'=>'Mục tiêu','profile'=>'Hồ sơ']];
@endphp
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" href="/icons/apple-180-v2.png">
<meta name="theme-color" content="{{ $landing?'#F5F3EE':'#0D0E10' }}">
<title>{{ $title }} · FIT90</title>
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="{{ $app?'workspace':($landing?'landing':'access') }}" @auth data-private @endauth @if($landing && !$member) data-signed-out @endif>
<div id="offline-notice" hidden tabindex="-1" role="alert">Đang ngoại tuyến. Thay đổi chưa được lưu. Kết nối lại trước khi gửi.</div>
<header class="rail">
<div class="brandline">
<a href="/" class="brand" aria-label="FIT90 · Trang chủ"><svg viewBox="0 0 44 34" width="39" height="32" fill="currentColor" aria-hidden="true"><path d="M1 32 12 2h31l-3 8H19l-1.6 4H34l-3 8H14l-3.7 10zm15 0 3-7h10l-3 7z"/></svg>FIT<span>90</span></a>
@if($app)<button id="menu-trigger" aria-expanded="false" aria-controls="menu"><x-icon name="menu"/> Menu</button>
@elseif($member)<form method="post" action="/logout">@csrf<button class="subtle">Đăng xuất</button></form>
@elseif($landing)<a href="/login">Đăng nhập <x-icon name="arrow" :size="17"/></a>
@else<a href="/">Trang chủ <x-icon name="open" :size="16"/></a>@endif
</div>
@if($app)
<div id="menu">
<nav aria-label="Điều hướng chính">
@foreach($groups as $group=>$items)
<p class="eyebrow">{{ $group }}</p>
@foreach($items as $path=>$label)
@continue($path==='goals' && !$member->profile)
@php($current=request()->is($path,$path.'/*') || ($path==='workout-plans' && request()->is('workouts','workouts/*','exercises','exercises/*')) || ($path==='diary' && request()->is('recognitions','recognitions/*')))
<a href="/{{ $path }}" @if($current) aria-current="page" @endif><x-icon :name="$path"/>{{ $label }}</a>
@endforeach
@endforeach
</nav>
<div class="identity">
<a href="/profile">
@if($member->profile?->avatar_path)<img src="/profile/avatar" alt="">@else<span class="avatar">{{ mb_strtoupper(mb_substr($member->name,0,1)) }}</span>@endif
<span class="truncate">{{ $member->name }}</span></a>
<form method="post" action="/logout">@csrf<button aria-label="Đăng xuất" title="Đăng xuất"><x-icon name="logout"/></button></form>
</div>
</div>
@endif
</header>
<div class="canvas">
<main class="view-{{ request()->segment(1) ?? 'home' }}">
@if(session('status'))<p role="status" class="notice">{{ session('status') === 'verification-link-sent' ? 'Đã gửi lại thư xác minh.' : session('status') }}</p>@endif
@if(isset($errors) && $errors->any())<ul role="alert" class="notice text-red-200">@foreach($errors->messages() as $name=>$messages)@foreach($messages as $error)@once($error)<li data-field="{{ $name }}">{{ $error }}</li>@endonce @endforeach @endforeach</ul>@endif
{{ $slot }}
</main>
<footer>
<span class="eyebrow">FIT90 / Nhật ký cá nhân</span>
<details id="install-guide"><summary>Cách cài FIT90</summary>
<p>Trong Chrome hoặc Edge, mở menu trình duyệt và chọn cài ứng dụng. Trên iPhone, mở Safari và chọn Chia sẻ → Thêm vào màn hình chính. Nếu thiếu tùy chọn cài, hãy mở trang bằng trình duyệt ngoài. FIT90 cần mạng để ghi nhật ký.</p></details>
</footer>
</div>
<dialog id="confirm-action" aria-labelledby="confirm-text">
<p id="confirm-text" class="text-lg font-semibold break-words"></p>
<div class="flex gap-3 flex-wrap mt-5"><button type="button" data-dismiss class="chip" autofocus>Quay lại</button><button type="button" data-accept class="primary">Xác nhận</button></div>
</dialog>
</body>
</html>
