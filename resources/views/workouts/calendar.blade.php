<x-shell title="Lịch tập">
<h1>Lịch tập tuần</h1>
<div class="flex gap-5 flex-wrap my-3"><a href="/workouts">Lịch sử tập</a><a href="/exercises">Thư viện bài tập</a><a href="/workout-plans/create">+ Thêm buổi</a></div>
@if($active)<a class="primary mb-4" href="/workouts/{{ $active->id }}">Tiếp tục · {{ $active->plan_snapshot['title'] }}</a>@endif
@if($plans->isEmpty())
<form method="post" action="/workout-plans/template" class="tile mb-4 space-y-3">@csrf
<h2>Khởi tạo lịch 5 buổi</h2>
<p class="muted">Thứ hai, ba, tư, sáu và bảy. Mỗi bài gợi ý 3 hiệp × 10 lần, nghỉ 60 giây. Bạn có thể đổi ngày và chỉnh từng bài.</p>
<button class="primary">Dùng lịch mẫu</button></form>
@endif
<div class="space-y-3">
@foreach(config('workouts.days') as $day=>$label)
@php($plan=$plans->get($day))
<article class="tile {{ $today===$day?'ring-1 ring-lime-300':'' }}">
<div class="flex justify-between items-center flex-wrap gap-2"><strong>{{ $label }}{{ $today===$day?' · Hôm nay':'' }}</strong>
@if($plan)<a href="/workout-plans/{{ $plan->id }}/edit">Sửa lịch</a>
@else<a href="/workout-plans/create?weekday={{ $day }}">Nghỉ · Thêm buổi</a>@endif</div>
@if($plan)
<h2>{{ $plan->title }}</h2><p class="muted">Áp dụng từ {{ date('d/m/Y',strtotime($plan->valid_from)) }}</p>
@foreach($plan->lines as $line)
<p class="muted">{{ $line->exercise->name }} · {{ $line->sets }} × {{ $line->reps }} @if($line->load_kg!==null)· {{ (float)$line->load_kg }} kg @endif · nghỉ {{ $line->rest_seconds }} giây</p>
@endforeach
@if(!$active)<form class="mt-3" action="/workouts" method="post" data-confirm="Bắt đầu buổi {{ $plan->title }} hôm nay?" data-accept="Bắt đầu">@csrf<input type="hidden" name="workout_plan_id" value="{{ $plan->id }}"><button class="chip">Bắt đầu buổi này</button></form>@endif
@endif
</article>
@endforeach
</div>
</x-shell>
