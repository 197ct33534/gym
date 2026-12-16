<div class="space-y-5">
<div class="flex flex-wrap justify-between gap-3 items-center">
<nav aria-label="Khoảng thời gian" class="flex flex-wrap gap-2">
@foreach([7,30,90] as $period)
<a href="/progress?date={{ $date }}&days={{ $period }}" class="chip {{ $days===$period?'bg-lime-300 text-zinc-950':'text-zinc-300' }}" @if($days===$period) aria-current="page" @endif>{{ $period }} ngày</a>
@endforeach
</nav>
<p class="muted">{{ date('d/m/Y',strtotime($bounds[0])) }} → {{ date('d/m/Y',strtotime($bounds[1])) }}</p>
</div>
@foreach(['kg'=>['Cân nặng','kg'],'waist_cm'=>['Vòng bụng','cm']] as $field=>[$label,$unit])
@php($metric=$series[$field])
<section class="tile">
<div class="flex flex-wrap items-center justify-between gap-2">
<h2>{{ $label }} · {{ $units->unit($unit) }}</h2>
<span class="muted">{{ $metric['count'] }} lần đo</span>
</div>
@if($metric['change']!==null)
<p class="muted">Thay đổi trong kỳ · <strong class="text-white whitespace-nowrap">{{ $metric['change']>0?'+':'' }}{{ $units->value($metric['change'],$unit) }} {{ $units->unit($unit) }}</strong></p>
@endif
@if($metric['count'])
<div wire:ignore data-trend="{{ json_encode($units->points($metric['points'],$unit)) }}" data-unit="{{ $units->unit($unit) }}" data-label="{{ $label }}" class="min-h-56" aria-label="{{ $label }} trong {{ $days }} ngày"></div>
@else
<p class="my-6 muted">Chưa có số đo trong khoảng này.</p>
@endif
</section>
@endforeach
<h2 id="history">Lịch sử đo</h2>
@forelse($history as $day=>$entries)
<details class="tile">
<summary class="cursor-pointer flex flex-wrap justify-between items-center gap-2 min-h-11">
<strong>{{ date('d/m/Y',strtotime($day)) }}</strong>
<span class="text-lime-300">{{ isset($entries['weights'])?$units->value((float)$entries['weights']->kg,'kg').' '.$units->unit('kg'):'—' }}</span>
<span class="text-sky-300">{{ isset($entries['measurements'])?$units->value((float)$entries['measurements']->waist_cm,'cm').' '.$units->unit('cm'):'—' }}</span>
<span class="muted">Sửa ▾</span>
</summary>
@foreach($entries as $relation=>$row)
@php($field=$relation==='weights'?'kg':'waist_cm')
<div class="mt-3 border-t pt-3 border-zinc-800">
<form method="post" action="/progress/{{ $relation }}/{{ $row->id }}" class="flex items-end gap-3 flex-wrap">
@csrf @method('PATCH')
<input type="hidden" name="days" value="{{ $days }}">
<label>Ngày đo<input type="date" required name="logged_on" value="{{ $day }}" max="{{ $today }}"></label>
<label>{{ $field==='kg'?'Cân nặng (kg)':'Vòng bụng (cm)' }}<input type="number" name="{{ $field }}" min="0.01" max="999.99" step="0.01" value="{{ $row->$field }}" required></label>
<button class="chip">Cập nhật</button>
</form>
<form method="post" action="/progress/{{ $relation }}/{{ $row->id }}" data-confirm="Xóa số đo này?" data-accept="Xóa">
@csrf @method('DELETE')
<button class="text-red-300">Xóa {{ $field==='kg'?'cân nặng':'vòng bụng' }}</button>
</form>
</div>
@endforeach
</details>
@empty<p class="muted">Chưa có lần đo nào trong kỳ.</p>@endforelse
</div>
