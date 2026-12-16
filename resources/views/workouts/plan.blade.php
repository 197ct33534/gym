<x-shell title="Thiết lập buổi tập">
<a href="/workout-plans">← Lịch tuần</a>
<h1 class="mb-4">{{ $plan?'Sửa lịch tập':'Tạo buổi tập' }}</h1>
@if($exercises->isEmpty())<a href="/exercises">Thêm bài vào thư viện trước</a>
@else
@php
$blank=['exercise_id'=>'','sets'=>3,'reps'=>10,'load_kg'=>'','rest_seconds'=>60];
$lines=old('lines',$plan?->lines->map(fn($line)=>$line->only(array_keys($blank)))->all()??[$blank]);
@endphp
<form class="space-y-4" method="post" action="/workout-plans{{ $plan?'/'.$plan->id:'' }}" x-data="{ rows: @js($lines), blank: @js($blank) }">
@csrf @if($plan) @method('PUT') @endif
<x-field label="Tên buổi tập" name="title" :value="$plan?->title" required maxlength="100"/>
<label>Ngày trong tuần<select name="weekday">
@foreach(config('workouts.days') as $i=>$label)
<option value="{{ $i }}" @selected(old('weekday',$plan?->weekday??request('weekday'))==$i)>{{ $label }}</option>
@endforeach</select></label>
<template x-for="(line,i) in rows" :key="i">
<fieldset class="tile space-y-3">
<label>Bài tập<select x-model="line.exercise_id" :name="'lines['+i+'][exercise_id]'" required>
<option value="">Chọn bài</option>
@foreach($exercises as $item)<option value="{{ $item->id }}">{{ $item->name }} · {{ $item->muscle_group }}</option>@endforeach
</select></label>
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
@foreach(['sets'=>'Hiệp','reps'=>'Lần / hiệp','load_kg'=>'Tạ (kg, tùy chọn)','rest_seconds'=>'Nghỉ (giây)'] as $key=>$title)
<label>{{ $title }}<input type="number" :name="'lines['+i+'][{{ $key }}]'" x-model="line.{{ $key }}" min="{{ in_array($key,['sets','reps'])?1:0 }}" step="{{ $key==='load_kg'?'0.01':'1' }}" @required($key!=='load_kg')></label>
@endforeach
</div>
<div class="flex gap-4"><button type="button" class="text-red-300" x-show="rows.length>1" @click="rows.splice(i,1)">Bỏ bài</button>
<button type="button" x-show="i>0" @click="rows.splice(i-1,0,rows.splice(i,1)[0])">Đưa lên</button></div>
</fieldset>
</template>
<button type="button" x-show="rows.length<20" class="chip" @click="rows.push({...blank})">+ Thêm bài</button>
<button class="primary">Lưu lịch</button>
</form>
@if($plan)
<form method="post" action="/workout-plans/{{ $plan->id }}" data-confirm="Bỏ buổi này khỏi lịch tuần?" data-accept="Bỏ buổi">@csrf @method('DELETE')<button class="text-red-300">Chuyển thành ngày nghỉ</button></form>
@endif
@livewireScripts
@endif
</x-shell>
