<x-shell title="Trang chủ">
<section class="cover">
<div>
<p class="eyebrow marker">Chương trình 90 ngày</p>
<h1>Tập luyện.<br>Ăn uống.<br><em>Tiến bộ.</em></h1>
<p>Ghi từng hiệp tập, kiểm tra lượng đạm trong mỗi bữa và theo dõi thay đổi của cơ thể qua từng tuần.</p>
<a class="primary" href="{{ auth()->check()?'/dashboard':'/register' }}">{{ auth()->check()?'Mở tổng quan':'Bắt đầu' }} <x-icon name="arrow"/></a>
</div>
<div class="cover-photo"><span>90</span></div>
</section>
<div class="chapters">
@foreach(['workout-plans'=>['Tập luyện','Xếp lịch tuần, ghi mức tạ và đếm thời gian nghỉ.'],'diary'=>['Dinh dưỡng','Đối chiếu năng lượng và đạm với mục tiêu trong ngày.'],'progress'=>['Tiến độ','So sánh cân nặng và vòng bụng sau 7, 30 hoặc 90 ngày.']] as $path=>[$name,$description])
<a href="{{ auth()->check()?'/'.$path:'/login' }}"><span class="eyebrow">0{{ $loop->iteration }}</span><h2>{{ $name }}</h2><x-icon name="open"/><p>{{ $description }}</p></a>
@endforeach
</div>
</x-shell>
