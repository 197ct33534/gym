<x-shell title="Thư viện bài tập">
<a href="/workout-plans">← Lịch tuần</a>
<h1 class="mb-5">Thư viện bài tập</h1>
<details class="tile"><summary>+ Thêm bài riêng</summary>@include('workouts.exercise-form',['exercise'=>null])</details>
<div class="fields mt-6">
<label>Tìm bài tập<input id="exercise-query" type="search" placeholder="Ví dụ kéo xô"></label>
<label>Nhóm cơ<select id="exercise-group"><option value="">Tất cả nhóm cơ</option>
@foreach($list->pluck('muscle_group')->unique()->sort() as $group)<option>{{ $group }}</option>@endforeach
</select></label></div>
<p id="exercise-empty" role="status" hidden class="my-4 muted">Không có bài phù hợp. Thử từ khóa hoặc nhóm cơ khác.</p>
<div class="grid sm:grid-cols-2 gap-3 mt-5">
@foreach($list as $exercise)
<article class="tile" data-exercise="{{ $exercise->name }}" data-group="{{ $exercise->muscle_group }}">
<details><summary class="cursor-pointer font-semibold">{{ $exercise->name }} <span class="muted">· {{ $exercise->muscle_group }}</span></summary>
<p class="mt-3">{{ $exercise->instructions ?: config('workouts.guides.'.$exercise->code,'Chưa có hướng dẫn cho bài này.') }}</p></details>
@if($exercise->user_id)
<details><summary class="cursor-pointer py-3 text-lime-300">Sửa bài</summary>
@include('workouts.exercise-form')
<form method="post" action="/exercises/{{ $exercise->id }}" data-confirm="Xóa bài tập riêng này?" data-accept="Xóa">@csrf @method('DELETE')<button class="text-red-300">Xóa bài</button></form></details>
@endif
</article>
@endforeach
</div>
</x-shell>
