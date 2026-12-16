@props(['training','date','today'])
@php($plan=$training['plan'])
<section class="training-hero">
<div class="hero-copy">
<p class="eyebrow marker">{{ $date===$today?'Buổi tập hôm nay':'Lịch tập · '.date('d/m/Y',strtotime($date)) }}</p>
<h2>@if($plan)@foreach(explode(' · ', $plan['title']) as $part)<span class="block">{{ $part }}</span>@endforeach@else{{ $training['scheduled']?'Ngày nghỉ theo lịch':'Chưa có lịch tập' }}@endif</h2>
@if($plan)
<div class="session-data"><span><x-icon name="workout-plans" :size="18"/>{{ $plan['lines_count'] }} bài tập</span><span><x-icon name="reports" :size="17"/>{{ $plan['lines_sum_sets'] }} hiệp</span></div>
@elseif(!empty($training['next_start']))<p>Lịch tiếp theo áp dụng từ {{ date('d/m/Y',strtotime($training['next_start'])) }}.</p>
@endif
@if($training['active_id'])
<p class="mb-2 text-sm break-words">Đang tập · {{ $training['active_title'] }} · {{ date('d/m/Y',strtotime($training['active_date'])) }}</p>
<a class="primary" href="/workouts/{{ $training['active_id'] }}">Tiếp tục buổi đang tập <x-icon name="arrow" :size="17"/></a>
@elseif($date===$today && $plan && !$training['plan_completed'])
<form method="post" action="/workouts" data-confirm="Bắt đầu buổi {{ $plan['title'] }} hôm nay?" data-accept="Bắt đầu">@csrf<input type="hidden" name="workout_plan_id" value="{{ $plan['id'] }}"><button class="primary">Bắt đầu tập <x-icon name="arrow" :size="17"/></button></form>
@else
<a class="primary" href="/workout-plans">Xem lịch tuần <x-icon name="arrow" :size="17"/></a>
@endif
</div>
<div class="weekline">
<span><x-icon name="meal-plans" :size="16"/>{{ $date===$today?'Tuần này':'Đến ngày xem' }} <b>{{ $training['week_completed'] }}{{ $training['week_goal']?' / '.$training['week_goal']:'' }} buổi</b></span>
<a href="/workout-plans">Lịch tuần <x-icon name="right" :size="15"/></a>
</div>
@foreach($training['sessions'] as $session)
@continue($session['id']===$training['active_id'])
<a class="session-link" href="/workouts/{{ $session['id'] }}">{{ $session['completed']?'Đã hoàn tất':'Đang tập' }} · {{ $session['title'] }} · {{ $session['sets'] }} hiệp →</a>
@endforeach
</section>
