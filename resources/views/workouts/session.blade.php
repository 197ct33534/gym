<x-shell :title="$log->plan_snapshot['title']">
<div class="flex justify-between flex-wrap"><a href="/workout-plans">← Lịch tuần</a><a href="/workouts">Lịch sử tập</a></div>
<h1 class="break-words">{{ $log->plan_snapshot['title'] }}</h1>
<p class="muted mt-2">{{ date('d/m/Y',strtotime($log->logged_on)) }} · {{ $log->started_at->timezone($log->timezone)->format('H:i') }} · {{ $log->timezone }}</p>
<p class="my-4 text-lime-300">{{ $log->finished_at?'Đã hoàn tất':'Đang tập' }} · {{ $log->sets->count() }} hiệp đã lưu</p>
@if(!$log->finished_at)
<aside id="long-session" class="notice" role="status" hidden>
Buổi tập đã kéo dài hơn 1 giờ. Nếu đã tập xong, hãy kiểm tra các hiệp và chốt buổi.
<a href="#session-actions">Đến cuối buổi</a>
</aside>
<div class="timer-bar">
<span>Đã tập <strong id="elapsed" data-start="{{ $log->started_at->timestamp }}" class="text-lime-300 tabular-nums"></strong></span>
<span id="rest" class="tabular-nums text-amber-200">Chưa nghỉ</span>
<button type="button" id="stop-rest" hidden>Kết thúc nghỉ</button>
</div>
<p class="muted mb-4">Nhập kết quả thực tế. Dùng 0 khi không dùng tạ hoặc không nghỉ. Bạn có thể tiếp tục từ hiệp đã lưu.</p>@endif
@foreach($log->plan_snapshot['lines'] as $position=>$line)
@php($sets=$log->sets->where('position',$position))
<section class="exercise-block" id="line-{{ $position }}">
<h2><span>{{ sprintf('%02d',$position) }}</span> {{ $line['name'] }}</h2>
<p class="muted">Kế hoạch · {{ $line['sets'] }} × {{ $line['reps'] }} @if($line['load_kg']!==null)· {{ (float)$line['load_kg'] }} kg @endif · nghỉ {{ $line['rest_seconds'] }} giây</p>
@if(!$log->finished_at && $line['rest_seconds'])<button type="button" class="chip mt-2" data-rest="{{ $line['rest_seconds'] }}">Nghỉ {{ $line['rest_seconds'] }} giây</button>@endif
@if($line['instructions'])<details class="muted"><summary>Hướng dẫn</summary><p>{{ $line['instructions'] }}</p></details>@endif
@foreach($sets as $set)
<div class="mt-3 border-t border-zinc-800 pt-2">
<p class="set-result"><x-icon name="check" :size="17"/> Hiệp {{ $set->set_no }} · {{ $set->reps }} lần · {{ (float)$set->load_kg }} kg · {{ $set->rest_seconds }} giây</p>
@if(!$log->finished_at)
<details><summary class="py-3 text-lime-300 cursor-pointer">Sửa hiệp</summary>
@include('workouts.set')
<form method="post" action="/workouts/{{ $log->id }}/sets/{{ $set->id }}" data-confirm="Xóa hiệp này?" data-accept="Xóa hiệp">@csrf @method('DELETE')<button class="text-red-300">Xóa hiệp</button></form>
</details>
@endif
</div>
@endforeach
@if(!$log->finished_at && $sets->count()<255)
@include('workouts.set',['set'=>null])
@elseif($sets->isEmpty())<p class="muted">Chưa ghi hiệp nào.</p>@endif
</section>
@endforeach
<div id="session-actions"></div>
@if(!$log->finished_at && $log->sets->isNotEmpty())
<form method="post" action="/workouts/{{ $log->id }}/finish" data-confirm="Hoàn tất và khóa kết quả buổi tập?" data-accept="Hoàn tất">@csrf<button class="primary w-full">Hoàn tất buổi tập</button></form>
@endif
<form method="post" action="/workouts/{{ $log->id }}" data-confirm="{{ $log->finished_at?'Xóa buổi tập khỏi lịch sử?':'Hủy buổi đang tập? Buổi này và các hiệp đã lưu sẽ không còn trong lịch sử.' }}" data-accept="{{ $log->finished_at?'Xóa buổi tập':'Xác nhận hủy' }}">@csrf @method('DELETE')<button class="text-red-300">{{ $log->finished_at?'Xóa buổi tập':'Hủy buổi đang tập' }}</button></form>
</x-shell>
