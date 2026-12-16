@php
$number=$set?->set_no??($sets->count()+1);
$last=$previous->get($line['exercise_id'])?->get($number);
@endphp
<form method="post" action="/workouts/{{ $log->id }}/sets{{ $set?'/'.$set->id:'' }}" class="set-editor">
@csrf
@if($set) @method('PATCH')
@else
<input type="hidden" name="position" value="{{ $position }}">
<input type="hidden" name="set_no" value="{{ $number }}">
@endif
<div class="set-number"><span>Hiệp</span><b>{{ $number }}</b></div>
<div class="last-set"><span>Lần trước</span><b>{{ $last?(float)$last->load_kg.' × '.$last->reps:'—' }}</b></div>
@foreach(['load_kg'=>'Tạ (kg)','reps'=>'Số lần','rest_seconds'=>'Nghỉ (s)'] as $key=>$label)
<label>{{ $label }}<input type="number" name="{{ $key }}" required value="{{ $set?->$key }}" placeholder="{{ $line[$key]??'—' }}" inputmode="{{ $key==='load_kg'?'decimal':'numeric' }}" min="{{ $key==='reps'?1:0 }}" step="{{ $key==='load_kg'?'0.01':'1' }}" max="{{ ['reps'=>9999,'load_kg'=>99999.99,'rest_seconds'=>86400][$key] }}"></label>
@endforeach
<button class="{{ $set?'chip':'primary' }}" aria-label="{{ $set?'Cập nhật hiệp':'Lưu hiệp '.$number }}"><x-icon name="check"/><span>{{ $set?'Cập nhật hiệp':'Lưu hiệp '.$number }}</span></button>
</form>
