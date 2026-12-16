@props(['training','date','today'])
<section class="tile mb-5">
<div class="flex justify-between gap-3 items-center flex-wrap">
<h2>Tập luyện</h2><a href="/workout-plans">Lịch tuần →</a>
</div>
<p class="muted">Từ thứ hai đến ngày xem · {{ $training['week_completed'] }} buổi hoàn tất @if($training['week_goal'])· mục tiêu {{ $training['week_goal'] }} buổi/tuần @endif</p>
@if($training['plan'])
<p class="mt-3">Theo lịch · {{ $training['plan']['title'] }} · {{ $training['plan']['lines_count'] }} bài</p>
@else
<p class="mt-3">{{ $training['scheduled']?'Ngày nghỉ theo lịch':'Chưa có lịch tập' }}</p>
@if(!empty($training['next_start']))<p class="muted">Lịch tiếp theo áp dụng từ {{ date('d/m/Y',strtotime($training['next_start'])) }}.</p>@endif
@endif
@foreach($training['sessions'] as $session)
<a class="block" href="/workouts/{{ $session['id'] }}">{{ $session['completed']?'Đã hoàn tất':'Đang tập' }} · {{ $session['title'] }} · {{ $session['sets'] }} hiệp →</a>
@endforeach
@if($training['active_id'])
<a class="primary mt-3" href="/workouts/{{ $training['active_id'] }}">Tiếp tục buổi đang tập</a>
@elseif($date===$today && $training['plan'] && !$training['completed'])
<form class="mt-3" method="post" action="/workouts" data-confirm="Bắt đầu buổi {{ $training['plan']['title'] }} hôm nay?" data-accept="Bắt đầu">@csrf<input type="hidden" name="workout_plan_id" value="{{ $training['plan']['id'] }}"><button class="primary">Bắt đầu tập</button></form>
@endif
</section>
