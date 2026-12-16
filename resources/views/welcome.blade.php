<x-shell title="Trang chủ">
<section class="py-10 sm:py-16">
<p class="uppercase tracking-widest text-xs text-lime-300 font-bold">Dinh dưỡng & vận động</p>
<h1 class="mt-5 text-5xl sm:text-7xl font-black tracking-tight">Mỗi ngày<br>một bước <span class="text-lime-300">tiến.</span></h1>
<p class="max-w-lg text-zinc-300 my-6">Ghi lại bữa ăn, theo dõi từng hiệp tập và xem cơ thể thay đổi qua từng tuần.</p>
@guest
<div class="flex gap-6 items-center"><a class="primary" href="/register">Bắt đầu</a><a href="/login">Đăng nhập</a></div>
@else
<a class="primary" href="/dashboard">Mở tổng quan →</a>
@endguest
</section>
<div class="grid sm:grid-cols-3 gap-4">
@foreach(['diary'=>['Nhật ký','Theo dõi năng lượng và đạm trong từng bữa ăn.'],'workout-plans'=>['Tập luyện','Xem lịch tuần và ghi kết quả từng hiệp.'],'progress'=>['Tiến độ','So sánh cân nặng và vòng bụng theo thời gian.']] as $path=>[$name,$description])
<section class="tile"><h2>{{ $name }}</h2><p class="muted mt-2">{{ $description }}</p>@auth<a class="mt-2" href="/{{ $path }}">Mở {{ mb_strtolower($name) }} →</a>@endauth</section>
@endforeach
</div>
</x-shell>
