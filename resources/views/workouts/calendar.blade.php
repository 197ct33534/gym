<x-shell title="Lịch tập">
<div class="dayhead"><h1>Lịch tập tuần</h1>
<div class="flex gap-3 flex-wrap items-center"><a class="chip" href="/workouts">Lịch sử tập</a><a class="chip" href="/exercises">Thư viện bài tập</a><a class="primary" href="/workout-plans/create">+ Thêm buổi</a></div></div>
@if($active)<a class="primary mb-4" href="/workouts/{{ $active->id }}">Tiếp tục · {{ $active->plan_snapshot['title'] }}</a>@endif
@if($plans->isEmpty())
<form method="post" action="/workout-plans/template" class="tile mb-4 space-y-3">@csrf
<h2>Khởi tạo lịch 5 buổi</h2>
<p class="muted">Thứ hai, ba, tư, sáu và bảy. Mỗi bài gợi ý 3 hiệp × 10 lần, nghỉ 60 giây. Bạn có thể đổi ngày và chỉnh từng bài.</p>
<button class="primary">Dùng lịch mẫu</button></form>
@endif
<div class="weekly">
@foreach(config('workouts.days') as $day=>$label)
@php($plan=$plans->get($day))
<article class="{{ $today===$day?'today':'' }}">
<div class="weekday"><strong>{{ $label }}</strong>@if($today===$day)<span class="eyebrow">Hôm nay</span>@endif</div>
@if(!$plan)<h2 class="muted">Ngày nghỉ</h2><a href="/workout-plans/create?weekday={{ $day }}">+ Thêm buổi</a>@endif
@if($plan)
<div><h2>{{ $plan->title }}</h2><p class="muted">Áp dụng từ {{ date('d/m/Y',strtotime($plan->valid_from)) }}</p>
<a href="/workout-plans/{{ $plan->id }}/edit">Sửa lịch <x-icon name="open" :size="15"/></a></div><div>
@foreach($plan->lines as $line)
<p class="muted">{{ $line->exercise->name }} · {{ $line->sets }} × {{ $line->reps }} @if($line->load_kg!==null)· {{ (float)$line->load_kg }} kg @endif · nghỉ {{ $line->rest_seconds }} giây</p>
@endforeach
</div>
@if(!$active)<form action="/workouts" method="post" data-confirm="Bắt đầu buổi {{ $plan->title }} hôm nay?" data-accept="Bắt đầu">@csrf<input type="hidden" name="workout_plan_id" value="{{ $plan->id }}"><button class="{{ $today===$day?'primary':'chip' }}">Bắt đầu buổi này</button></form>@endif
@endif
</article>
@endforeach
</div>
</x-shell>
