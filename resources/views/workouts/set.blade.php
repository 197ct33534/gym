<form method="post" action="/workouts/{{ $log->id }}/sets{{ $set?'/'.$set->id:'' }}" class="my-4 space-y-3">
@csrf
@if($set) @method('PATCH')
@else
<input type="hidden" name="position" value="{{ $position }}">
<input type="hidden" name="set_no" value="{{ $sets->count()+1 }}">
@endif
<div class="grid grid-cols-3 gap-2">
@foreach(['reps'=>'Số lần','load_kg'=>'Tạ (kg)','rest_seconds'=>'Nghỉ (giây)'] as $key=>$label)
<label>{{ $label }}<input type="number" name="{{ $key }}" required value="{{ $set?->$key }}" placeholder="{{ $line[$key]??'—' }}" min="{{ $key==='reps'?1:0 }}" step="{{ $key==='load_kg'?'0.01':'1' }}" max="{{ ['reps'=>9999,'load_kg'=>99999.99,'rest_seconds'=>86400][$key] }}"></label>
@endforeach
</div>
<button class="{{ $set?'chip':'primary' }}">{{ $set?'Cập nhật hiệp':'Lưu hiệp '.($sets->count()+1) }}</button>
</form>
